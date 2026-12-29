// Steam login and the shared secret come from .env in this folder (see .env.example)
process.loadEnvFile(require('path').join(__dirname, '.env'));

const { token: internalToken, requireInternalToken } = require('../internal-token');
const { retryRefused } = require('../retry-refused');
const SteamUser = require('steam-user');
const SteamCommunity = require('steamcommunity');
const TradeOfferManager = require('steam-tradeoffer-manager');
const express = require('express');

// 🔥 Socket.io client setup
const { io } = require('socket.io-client');
const socket = io('http://localhost:3000'); // adjust if needed

// 🔗 SteamID ➜ UserID map
const steamIdToUserId = {};

socket.on('connect', () => {
  console.log('🤖 Bot connected to chat server');
});

socket.on('global:join', ({ steam_id, user_id }) => {
  steamIdToUserId[steam_id] = user_id;
  console.log(`🔗 Linked steam ID ${steam_id} ➜ user ID ${user_id}`);
});

socket.on('map-user', ({ user_id, steam_id }) => {
  steamIdToUserId[steam_id] = user_id;
  console.log(`🧠 Mapped Steam ID ${steam_id} to user ID ${user_id}`);
});

// Steam Setup
const client = new SteamUser();

client.on('error', (err) => {
  console.error('🔥 SteamClient error:', err);
});

const community = new SteamCommunity();
const manager = new TradeOfferManager({
  steam: client,
  community: community,
  language: 'en',
});

const logOnOptions = {
  accountName: process.env.STEAM_ACCOUNT_NAME,
  password: process.env.STEAM_PASSWORD,
};

client.logOn(logOnOptions);

client.on('loggedOn', () => {
  console.log('✅ Logged into Steam as ' + client.steamID.getSteam3RenderedID());
});

client.on('webSession', (sessionID, cookies) => {
  community.setCookies(cookies);
  manager.setCookies(cookies, (err) => {
    if (err) {
      console.log('❌ Error setting cookies for trade manager:', err);
      return;
    }
    console.log('✅ Trade manager is ready.');
  });
});

// Every request below goes to Laravel, so each one carries the shared secret
const fetch = (url, options = {}) => import('node-fetch').then(({ default: fetch }) =>
  retryRefused(() => fetch(url, { ...options, headers: { ...options.headers, 'X-Internal-Token': internalToken } })));

// ✅ Helper: fetch BOT inventory (not seller)
async function getInventory(appid, contextid) {
  return new Promise((resolve, reject) => {
    manager.getInventoryContents(appid, contextid, false, (err, inventory) => {
      if (err) {
        console.error("❌ Error fetching bot inventory:", err);
        return reject(err);
      }
      resolve(inventory || []);
    });
  });
}

// ✅ Helper: wait
const wait = (ms) => new Promise(res => setTimeout(res, ms));

// ✅ Helper: rescan bot inventory until item is found
async function findUpdatedItem(oldItem, retries = 5, delay = 3000) {
  for (let attempt = 1; attempt <= retries; attempt++) {
    console.log(`🔎 Attempt ${attempt}/${retries}...`);

    let inventory;
    try {
      inventory = await getInventory(oldItem.appid, oldItem.contextid);
    } catch (err) {
      console.error("❌ Error fetching inventory:", err);
      return null;
    }

    if (inventory.length > 0) {
      console.log("📦 Inventory sample:", inventory.slice(0, 3).map(i => ({
        assetid: i.assetid,
        classid: i.classid,
        name: i.market_hash_name
      })));

      // Find items with same classid + name
      const candidates = inventory.filter(item =>
        item.classid === oldItem.classid &&
        item.market_hash_name === oldItem.market_hash_name
      );

      if (candidates.length > 0) {
        // Pick the "newest" (highest assetid)
        const bestMatch = candidates.reduce((a, b) =>
          BigInt(a.assetid) > BigInt(b.assetid) ? a : b
        );

        console.log(`✅ Found candidate(s): ${candidates.map(c => c.assetid).join(", ")}`);
        console.log(`👉 Selected best match: ${bestMatch.assetid}`);
        return bestMatch;
      }
    }

    if (attempt < retries) {
      const waitTime = delay * Math.pow(2, attempt - 1); // exponential backoff
      console.log(`⏳ Item not found (attempt ${attempt}/${retries}), retrying in ${waitTime}ms...`);
      await wait(waitTime);
    }
  }

  console.warn(`⚠️ Could not find updated item after ${retries} retries, falling back to old asset_id`);
  return null;
}

// ✅ DB Helper: get by assetid
async function getDbItemByAssetId(assetid) {
  const res = await fetch(`http://127.0.0.1:8000/api/auction-bot/item-by-assetid/${assetid}`);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  return res.json();
}

// ✅ DB Helper: fallback get by classid+instanceid
async function getDbItemByClassInstance(classid, instanceid) {
  const res = await fetch(`http://127.0.0.1:8000/api/auction-bot/item-by-class/${classid}/${instanceid}`);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  return res.json();
}

// ✅ Helper: Update DB for cancelled items
async function markItemsCancelled(items, type, statusOverride = "cancelled") {
  console.log("🛑 markItemsCancelled called with:", items.length, "items");
  if (!items.length) return;

  for (const item of items) {
    try {
      let dbItem;

      // 🔎 Try lookup by assetid first
      try {
        dbItem = await getDbItemByAssetId(item.assetid);
      } catch (e) {
        console.warn(`⚠️ No DB item found for assetid ${item.assetid}, fallback to class+instance...`);
        try {
          dbItem = await getDbItemByClassInstance(item.classid, item.instanceid);
        } catch (e2) {
          console.error("❌ Still no DB item found, skipping cancelled update:", e2.message);
          continue;
        }
      }

      const payload = {
        id: dbItem.id,
        steam_asset_id: item.assetid,
        context_id: item.contextid,
        appid: item.appid,
        status_override: statusOverride,
        type,
      };

      const res = await fetch("http://127.0.0.1:8000/api/auction-bot/update-status-auction", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });

      const text = await res.text();
      try {
        const json = JSON.parse(text);
        console.log("✅ Cancelled item updated:", json);
      } catch {
        console.warn("⚠️ Backend response not JSON. Raw:", text);
      }
    } catch (err) {
      console.error("❌ Error updating cancelled item:", err);
    }
  }
}

// ✅ Offer State Change Handler
manager.on("sentOfferChanged", async (offer, oldState) => {
  try {
    const type = offer.data("type") || "unknown";
    const dbId = offer.data("db_id");

    if (!dbId) {
      console.warn(`⚠️ Offer ${offer.id} has no DB ID stored, skipping update.`);
      return;
    }

    // --- Accepted trade logic ---
    if (offer.state === TradeOfferManager.ETradeOfferState.Accepted) {
      console.log(`✅ Trade offer accepted [${type}]`);

      const offerDetails = await new Promise((resolve, reject) => {
        manager.getOffer(offer.id, (err, fullOffer) => (err ? reject(err) : resolve(fullOffer)));
      });

      if (type === "deposit") {
        const item = offer.itemsToReceive[0];
        const matchedItem = await findUpdatedItem(item);
        const isTradable = matchedItem?.tradable ?? false;
        const tradeLockExpiration = offerDetails.trade_lock_expiration_time;

        let dbItem;
        try {
          dbItem = await getDbItemByAssetId(item.assetid);
        } catch {
          dbItem = await getDbItemByClassInstance(item.classid, item.instanceid);
        }

        const payload = {
          id: dbItem.id,
          steam_asset_id: matchedItem?.assetid || item.assetid,
          context_id: item.contextid,
          appid: item.appid,
          trade_locked_until: !isTradable
            ? matchedItem?.cache_expiration
              ? Math.floor(new Date(matchedItem.cache_expiration).getTime() / 1000)
              : Math.floor(Date.now() / 1000) + 7 * 24 * 60 * 60 + 3600
            : tradeLockExpiration || null,
          status_override: "holding",
          type: "deposit",
        };

        console.log("🔥 Final payload about to send:", payload);
        console.log("🔎 AssetID check:", {
          original: item.assetid,
          matched: matchedItem?.assetid,
          dbId: dbItem.id
        });

        const res = await fetch("http://127.0.0.1:8000/api/auction-bot/update-status-auction", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });

        console.log(`[deposit] Backend updated:`, await res.text());
      }

      else if (type === "buy") {
        const payload = {
          id: dbId,
          bot_status: "delivered",
          listing_status: false,
          is_sold: true,
          type: "buy",
          status_override: null,
        };

        const res = await fetch("http://127.0.0.1:8000/api/auction-bot/update-status-auction", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });

        console.log(`[buy] Backend updated:`, await res.text());
      }

      else if (type === "return") {
        const payload = {
          id: dbId,
          bot_status: "returned",
          listing_status: false,
          is_sold: false,
          type: "return",
          status_override: null,
        };

        const res = await fetch("http://127.0.0.1:8000/api/auction-bot/update-status-auction", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });

        console.log(`[return] Backend updated:`, await res.text());
      }
    }

    // --- Declined trade logic ---
    else if (offer.state === TradeOfferManager.ETradeOfferState.Declined) {
      console.log(`⚠ Trade offer declined [${type}]`);

      const offerDetails = await new Promise((resolve, reject) => {
        manager.getOffer(offer.id, (err, fullOffer) => (err ? reject(err) : resolve(fullOffer)));
      });

      const items = [...(offerDetails?.itemsToGive || []), ...(offerDetails?.itemsToReceive || [])];

      if (type === "deposit") {
        await markItemsCancelled(items, "deposit");
      } else if (type === "buy") {
        await markItemsCancelled(items, "buy", "cancelled");
        console.log("ℹ️ Buy offer declined — bot status reverted to holding.");
      } else if (type === "return") {
        await markItemsCancelled(items, "return", "holding");
        console.log("ℹ️ Return offer declined — item remains with bot.");
      }
    
      const steamId = offer.partner.getSteamID64();
      const userId = steamIdToUserId[steamId];
    }

    // --- Canceled trade logic ---
    else if (offer.state === TradeOfferManager.ETradeOfferState.Canceled) {
      console.log(`⚠ Trade offer canceled [${type}]`);

      const offerDetails = await new Promise((resolve, reject) => {
        manager.getOffer(offer.id, (err, fullOffer) => (err ? reject(err) : resolve(fullOffer)));
      });

      const items = [...(offerDetails?.itemsToGive || []), ...(offerDetails?.itemsToReceive || [])];

      if (type === "deposit") {
        await markItemsCancelled(items, "deposit");
      } else if (type === "buy") {
        await markItemsCancelled(items, "buy", "cancelled");
        console.log("ℹ️ Buy offer canceled — bot status reverted to holding.");
      } else if (type === "return") {
        await markItemsCancelled(items, "return", "holding");
        console.log("ℹ️ Return offer canceled — item remains with bot.");
      }
    }
  } catch (err) {
    console.error("❌ Error handling sentOfferChanged:", err);
  }
});

// ✅ Express API
const app = express();
const PORT = 3002;
app.use(requireInternalToken); // only Laravel may ask for offers
app.use(express.json());

// 🔹 Simple in-memory trade queue
const tradeQueue = [];
let isProcessing = false;

function processQueue() {
  if (isProcessing || tradeQueue.length === 0) return;
  isProcessing = true;

  const { req, res } = tradeQueue.shift();

  // --- your original code starts here ---
  console.log("Received POST /send-offer", req.body);
  const { steam_id, asset_id, context_id, appid, type, db_id } = req.body;

  if (!steam_id || !asset_id || !context_id || !appid || !type || !db_id) {
    res.status(400).json({ error: "Missing fields" });
    isProcessing = false;
    setTimeout(processQueue, 3000); // ⏳ wait 3s before next
    return;
  }

  try {
    const offer = manager.createOffer(steam_id);

    if (type === "deposit") {
      // Seller → Bot
      offer.addTheirItem({
        appid: parseInt(appid),
        contextid: context_id,
        assetid: asset_id,
      });
      offer.setMessage("Please send this item for listing.");
    }
    else if (type === "buy") {
      // Bot → Buyer
      offer.addMyItem({
        appid: parseInt(appid),
        contextid: context_id,
        assetid: asset_id,
      });
      offer.setMessage("This is the item you selected. Please confirm trade to continue.");
    }
    else if (type === "return") {
      // Bot → Seller
      offer.addMyItem({
        appid: parseInt(appid),
        contextid: context_id,
        assetid: asset_id,
      });
      offer.setMessage("Returning your unsold item back to you.");
    }
    else {
      res.status(400).json({ error: "Invalid type" });
      isProcessing = false;
      setTimeout(processQueue, 3000); // ⏳ wait 3s before next
      return;
    }

    // Store metadata for sentOfferChanged
    offer.data("type", type);
    offer.data("db_id", db_id);

    offer.send((err, status) => {
      if (err) {
        console.error("❌ Offer error:", err.message || err.toString());
        res.status(500).json({ error: "Failed to send offer" });
        isProcessing = false;
        setTimeout(processQueue, 3000); // ⏳ wait 3s before next
        return;
      }
      console.log(`✅ Trade offer sent [${type}]:`, status);

      // 🔥 Schedule auto-cancel after 5 minutes
      const expireMs = 5 * 60 * 1000;
      setTimeout(() => {
        manager.getOffer(offer.id, async (err, fullOffer) => {
          if (err) {
            console.error(`❌ Error fetching offer ${offer.id} for expiry check:`, err);
            return;
          }

          if (fullOffer.state === TradeOfferManager.ETradeOfferState.Active) {
            console.log(`⏰ Offer ${offer.id} expired after 5 min. Cancelling...`);
            fullOffer.cancel(async (err) => {
              if (err) {
                console.error(`❌ Failed to cancel expired offer ${offer.id}:`, err);
                return;
              }
              console.log(`🛑 Offer ${offer.id} successfully cancelled due to timeout.`);

              // 🔗 Trigger DB + frontend updates
              const items = [
                ...(fullOffer.itemsToGive || []),
                ...(fullOffer.itemsToReceive || []),
              ];

              if (type === "deposit") {
                // Mark deposits as cancelled too
                await markItemsCancelled(items, "deposit", "cancelled");
                console.log("ℹ️ Deposit offer expired — items marked cancelled.");
              } else if (type === "buy") {
                await markItemsCancelled(items, "buy", "cancelled");
                console.log("ℹ️ Buy offer expired — items marked cancelled.");
              } else if (type === "return") {
                await markItemsCancelled(items, "return", "holding");
                console.log("ℹ️ Return offer expired — items remain with bot.");
              }
            });
          }
        });
      }, expireMs);

      res.json({ success: true, status, type });
      isProcessing = false;
      setTimeout(processQueue, 3000); // ⏳ wait 3s before next
    });

  } catch (err) {
    console.error("❌ Trade send error:", err.message || err.toString());
    res.status(500).json({ error: "Unexpected error" });
    isProcessing = false;
    setTimeout(processQueue, 3000); // ⏳ wait 3s before next
  }
}

// ✅ Wrap /send-offer with queue
app.post("/send-offer", (req, res) => {
  tradeQueue.push({ req, res });
  console.log(`📥 Job queued. Current queue length: ${tradeQueue.length}`);
  processQueue();
});

app.listen(PORT, '127.0.0.1', () => {
  console.log(`🚀 Auction Bot API listening on port ${PORT}`);
});
