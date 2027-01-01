// Run with: node --test tests/services.test.js (needs npm install in ChatServer, BNSBot and AUCBot)
const { test, before, after } = require('node:test');
const assert = require('node:assert');
const crypto = require('node:crypto');
const http = require('node:http');
const Module = require('node:module');
const { once, EventEmitter } = require('node:events');
const { Readable, Writable } = require('node:stream');
const { setTimeout: sleep } = require('node:timers/promises');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const WebSocket = require('../ChatServer/node_modules/ws');
const ETradeOfferState = require('../BNSBot/node_modules/steam-tradeoffer-manager/resources/ETradeOfferState');

const SECRET = 'test-secret';

// Nothing real may be used: no .env files, no Steam, no chat server connection, no fixed ports
const offers = [];
let steam; // the last one made by a bot is its trade manager
let steamOffer = {}; // what Steam answers when a bot asks for an offer
let inventory = [];
class FakeSteam extends EventEmitter {
  static ETradeOfferState = ETradeOfferState;
  constructor() { super(); steam = this; }
  logOn() {}
  getOffer(id, done) { done(null, steamOffer); }
  getInventoryContents(appid, contextid, tradableOnly, done) { done(null, inventory); }
  createOffer(steamId) {
    return { addTheirItem() {}, addMyItem() {}, setMessage() {}, data() {}, send: (done) => { offers.push(steamId); done(null, 'sent'); } };
  }
}
const stubs = {
  'steam-user': FakeSteam,
  'steamcommunity': FakeSteam,
  'steam-tradeoffer-manager': FakeSteam,
  'socket.io-client': { io: () => new EventEmitter() },
};
const load = Module._load;
Module._load = (name, ...rest) => stubs[name] || load(name, ...rest);
process.loadEnvFile = () => {};
console.log = () => {}; // the bots' output can garble the results node --test sends over stdout
delete process.env.HOST;

// Requests from the bots to Laravel are recorded, never sent. Each one takes the next answer: a status or an error.
const toLaravel = [];
let answers = [];
const { request } = http;
http.request = (url, options, ...rest) => {
  if (!String(url).startsWith('http://127.0.0.1:8000/')) return request(url, options, ...rest);
  const sent = [String(url), new Headers(options.headers).get('X-Internal-Token')];
  toLaravel.push(sent);
  if (!answers.length) throw new Error('not sent');

  const answer = answers.shift();
  const chunks = [];
  return Object.assign(new Writable({
    write(chunk, encoding, done) { chunks.push(chunk); done(); },
    final(done) {
      sent.push(options.method, String(Buffer.concat(chunks)));
      if (answer instanceof Error) return done(answer);
      this.emit('response', Object.assign(Readable.from(['{}']), { statusCode: answer, headers: {}, rawHeaders: [] }));
      done();
    },
  }), { abort() {}, setTimeout() {} });
};

const servers = [];
const listen = http.Server.prototype.listen;
http.Server.prototype.listen = function (port, host, done) {
  servers.push({ server: this, port, host });
  return listen.call(this, 0, host, done);
};

async function start(file) {
  require(file);
  const started = servers.at(-1);
  if (!started.server.listening) await once(started.server, 'listening');
  return { ...started, url: `http://127.0.0.1:${started.server.address().port}` };
}

const post = (url, body, token) => fetch(url, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', ...(token && { 'X-Internal-Token': token }) },
  body: JSON.stringify(body),
});

// The same steps as App\Services\ChatServer::token()
function chatToken(user, { secret = SECRET, expiresIn = 60 } = {}) {
  return signed(JSON.stringify({ ...user, exp: Math.floor(Date.now() / 1000) + expiresIn }), secret);
}
function signed(json, secret = SECRET) {
  const payload = Buffer.from(json).toString('base64url');
  const key = crypto.createHmac('sha256', secret).update('chat-token').digest('hex');
  return `${payload}.${crypto.createHmac('sha256', key).update(payload).digest('hex')}`;
}

let chat;
const sockets = [];

// Minimal Socket.IO client: https://socket.io/docs/v4/socket-io-protocol
async function connect(token) {
  const ws = new WebSocket(`${chat.url.replace('http', 'ws')}/socket.io/?EIO=4&transport=websocket`);
  sockets.push(ws);
  const client = {
    events: [],
    emit: (...args) => ws.send('42' + JSON.stringify(args)),
    named: (name) => client.events.filter(([event]) => event === name).map(([, data]) => data),
  };
  client.refused = await new Promise((resolve) => ws.on('message', (raw) => {
    const packet = String(raw);
    if (packet[0] === '0') ws.send('40' + JSON.stringify(token ? { token } : {}));
    if (packet.startsWith('40')) resolve(false);
    if (packet.startsWith('44')) resolve(true);
    if (packet.startsWith('42')) client.events.push(JSON.parse(packet.slice(2)));
  }));
  return client;
}
const settle = () => sleep(100); // real time, also while a test replaces setTimeout

before(async () => {
  // Checked first: afterwards the module is cached with a token
  for (const file of ['../ChatServer/chat.js', '../BNSBot/bot1.js', '../AUCBot/bot2.js']) {
    process.env.INTERNAL_API_TOKEN = '';
    assert.throws(() => require(file), /INTERNAL_API_TOKEN is missing/);
  }
  assert.strictEqual(servers.length, 0);

  process.env.INTERNAL_API_TOKEN = SECRET;
  chat = await start('../ChatServer/chat.js');
});

after(() => {
  sockets.forEach((ws) => ws.terminate());
  servers.forEach(({ server }) => { server.closeAllConnections(); server.close(); });
  setImmediate(() => process.exit()); // the bots' timers would delay the exit
});

test('chat server listens on this computer only and protects every emit route', async () => {
  assert.deepStrictEqual([chat.port, chat.host], [3000, '127.0.0.1']);

  for (const event of ['chat-message', 'chat-seen', 'bid', 'purchase', 'auction', 'auction-finished', 'system', 'report']) {
    for (const token of [undefined, 'wrong']) {
      assert.strictEqual((await post(`${chat.url}/emit-${event}`, {}, token)).status, 401, event);
    }
    assert.strictEqual((await post(`${chat.url}/emit-${event}`, {}, SECRET)).status, 400, event); // right token, empty body
  }
});

test('forged, expired and foreign tokens are refused', async () => {
  const user = { id: 1, username: 'ann' };
  const [payload, signature] = chatToken(user).split('.');
  const other = Buffer.from(JSON.stringify({ id: 2, username: 'bob', exp: 9999999999 })).toString('base64url');

  for (const token of [
    'x', payload, `${payload}.`, `${payload}.${signature.slice(2)}`, `${other}.${signature}`,
    chatToken(user, { secret: 'other' }), chatToken(user, { expiresIn: -1 }),
    // Not a token at all, or signed but without a usable user
    { split: 1 }, ['x'], 5, true, '.', signed('not json'), signed('null'), signed('[]'), signed(''),
    signed('{"exp":9999999999}'), signed('{"id":{},"username":"x","exp":9999999999}'), signed('{"id":1,"username":{},"exp":9999999999}'),
  ]) {
    assert.strictEqual((await connect(token)).refused, true, token);
  }
  assert.strictEqual((await connect(chatToken(user))).refused, false);
});

test('no input from a browser can stop the server', async () => {
  const client = await connect(chatToken({ id: 1, username: 'ann' }));
  const values = [{ toString: 1, valueOf: 1 }, [], [[1]], null, '1', 'x', 1.5, 1e300, true];
  for (const value of values) {
    client.emit('chat:join', { otherUserId: value });
    client.emit('item:join', { itemId: value });
    client.emit('auction:join', { auctionId: value });
    for (const event of ['chat:join', 'item:join', 'auction:join', 'chat:typing', 'chat:stop_typing', 'error', 'unknown']) client.emit(event, value);
  }
  for (const event of ['chat:join', 'item:join', 'auction:join', 'chat:typing', 'error']) client.emit(event);
  await settle();
  assert.deepStrictEqual(client.events, []); // none of them joined a room

  client.emit('auction:join', { auctionId: 71 });
  await settle();
  assert.deepStrictEqual(client.named('auction:userJoined'), [{ auctionId: 71, username: 'ann' }]);
});

test('malformed requests from Laravel do not stop the server', async () => {
  const bad = { toString: 1, valueOf: 1 };
  const all = Object.fromEntries(['senderId', 'receiverId', 'message', 'seenBy', 'otherUserId', 'seenAt', 'auctionId', 'newBid', 'bidderName', 'userId', 'type']
    .map((name) => [name, bad]));
  for (const event of ['chat-message', 'chat-seen', 'bid', 'purchase', 'auction', 'auction-finished', 'system', 'report']) {
    for (const body of [undefined, null, [], 'x', { ...all, payload: { ...bad, report_id: bad } }]) {
      assert.ok((await post(`${chat.url}/emit-${event}`, body, SECRET)).status >= 400, event);
    }
  }
  assert.strictEqual((await post(`${chat.url}/emit-auction-finished`, { auctionId: 1 }, SECRET)).status, 200);
});

test('a token made by the Laravel code is accepted', async () => {
  const token = execFileSync('php', ['-r', `
    namespace App\\Models { class User { public $id = 7; public $username = 'Zoë/ü'; } }
    namespace { function config() { return '${SECRET}'; } require 'GameStuff/app/Services/ChatServer.php';
      echo App\\Services\\ChatServer::token(new App\\Models\\User); }`], { cwd: path.join(__dirname, '..'), encoding: 'utf8' });

  const client = await connect(token);
  assert.strictEqual(client.refused, false);
  client.emit('auction:join', { auctionId: 70 });
  await settle();
  assert.deepStrictEqual(client.named('auction:userJoined'), [{ auctionId: 70, username: 'Zoë/ü' }]);
});

test('messages, typing and seen marks reach only the two people in the chat', async () => {
  const [ann, bob, eve, guest] = await Promise.all([
    connect(chatToken({ id: 1, username: 'ann' })), connect(chatToken({ id: 2, username: 'bob' })),
    connect(chatToken({ id: 3, username: 'eve' })), connect(),
  ]);
  ann.emit('chat:join', { otherUserId: 2 });
  bob.emit('chat:join', { otherUserId: 1 });
  for (const outsider of [eve, guest]) {
    // The fields browsers used to be trusted with
    outsider.emit('chat:join', { userId: 1, otherUserId: 2, roomId: 'chat_between_1_2' });
    outsider.emit('global:join', { userId: 2 });
    outsider.emit('chat:join', null);
    outsider.emit('chat:send', { senderId: 1, receiverId: 2, message: 'fake', roomId: 'chat_between_1_2' });
    outsider.emit('chat:seen', { userId: 2, otherUserId: 1, roomId: 'chat_between_1_2' });
  }
  await settle();
  ann.emit('chat:typing', { username: 'admin', roomId: 'chat_between_2_3' });
  await settle();

  await post(`${chat.url}/emit-chat-message`, { senderId: 1, senderUsername: 'ann', receiverId: 2, message: 'hi' }, SECRET);
  await post(`${chat.url}/emit-chat-seen`, { seenBy: 2, otherUserId: 1, seenAt: 'now' }, SECRET);
  await post(`${chat.url}/emit-report`, { userId: 2, payload: { report_id: 5 } }, SECRET);
  await settle();

  assert.deepStrictEqual(bob.named('chat:typing'), [{ username: 'ann' }]);
  assert.deepStrictEqual(bob.named('chat:receive'), [{ senderId: 1, senderUsername: 'ann', message: 'hi' }]);
  assert.deepStrictEqual(ann.named('chat:seen'), [{ seenBy: 2, seenAt: 'now' }]);
  assert.strictEqual(bob.named('notification:new').length, 1); // reports go to that admin only
  assert.strictEqual(ann.named('notification:new').length, 0);
  assert.deepStrictEqual([eve.events, guest.events], [[], []]);
});

test('guests watch auctions but cannot announce bids or results', async () => {
  const [guest, watcher] = await Promise.all([connect(), connect()]);
  watcher.emit('auction:join', { auctionId: 9 });
  await settle();
  guest.emit('auction:join', { auctionId: 9, username: 'admin' });
  guest.emit('auction:placeBid', { auctionId: 9, newBid: 999, bidderName: 'x' });
  guest.emit('auction:ended', { auctionId: 9, winnerName: 'x', winningBid: 1 });
  await settle();
  const bid = { auctionId: 9, newBid: 50, bidderName: 'ann', time: 'now' };
  await post(`${chat.url}/emit-bid`, bid, SECRET);
  await post(`${chat.url}/emit-auction-finished`, { auctionId: 9 }, SECRET);
  sockets.at(-2).close(); // the guest
  await settle();

  assert.deepStrictEqual(watcher.events, [
    ['auction:userJoined', { auctionId: 9, username: 'Guest' }],
    ['auction:userJoined', { auctionId: 9, username: 'Guest' }],
    ['auction:bidUpdated', bid],
    ['auction_finished', { auctionId: 9 }],
    ['auction:userLeft', { auctionId: '9', username: 'Guest' }],
  ]);
});

test('an item page shows how many people view it, and nothing about who they are', async () => {
  const ann = await connect(chatToken({ id: 1, username: 'ann' }));
  const bob = await connect(chatToken({ id: 2, username: 'bob' }));
  const bobSocket = sockets.at(-1);
  const bobTab = await connect(chatToken({ id: 2, username: 'bob' }));
  const bobTabSocket = sockets.at(-1);
  const guest = await connect();
  // The messages that ann gets because of the action
  const sees = async (action) => { ann.events.length = 0; action(); await settle(); return ann.events; };
  const count = (number) => [['item:viewers', { count: number }]];

  assert.deepStrictEqual(await sees(() => ann.emit('item:join', { itemId: 5 })), count(1));
  assert.deepStrictEqual(await sees(() => guest.emit('item:join', { itemId: 5, userId: 3 })), []);
  assert.deepStrictEqual(await sees(() => bob.emit('item:join', { itemId: 5, userId: 3, username: 'eve' })), count(2));
  assert.deepStrictEqual(await sees(() => bobTab.emit('item:join', { itemId: 5 })), count(2));
  assert.deepStrictEqual(await sees(() => bobSocket.close()), count(2)); // his other tab is still open

  bobTab.events.length = 0;
  assert.deepStrictEqual(await sees(() => bobTab.emit('item:join', { itemId: 6 })), count(1));
  assert.deepStrictEqual(bobTab.events, count(1)); // only the item he moved to
  assert.deepStrictEqual(await sees(() => bobTab.emit('item:join', { itemId: 5 })), count(2));
  assert.deepStrictEqual(await sees(() => bobTabSocket.close()), count(1));
  assert.deepStrictEqual(guest.events, []);
});

for (const [file, port, report] of [
  ['../BNSBot/bot1.js', 3001, 'bot/update-status'],
  ['../AUCBot/bot2.js', 3002, 'auction-bot/update-status-auction'],
]) {
  test(`${path.basename(file)} only works for Laravel and proves itself to it`, async () => {
    const bot = await start(file);
    assert.deepStrictEqual([bot.port, bot.host], [port, '127.0.0.1']);

    const offer = { steam_id: file, asset_id: '1', context_id: '2', appid: 730, type: 'deposit', db_id: 1 };
    for (const token of [undefined, 'wrong']) {
      assert.strictEqual((await post(`${bot.url}/send-offer`, offer, token)).status, 401);
    }
    assert.ok(!offers.includes(file));

    assert.strictEqual((await post(`${bot.url}/send-offer`, offer, SECRET)).status, 200);
    assert.ok(offers.includes(file));

    steam.emit('sentOfferChanged', { id: 1, state: 3, data: (key) => ({ type: 'buy', db_id: 1 })[key] });
    await settle();
    assert.deepStrictEqual(toLaravel.at(-1), [`http://127.0.0.1:8000/api/${report}`, SECRET]);
  });

  test(`${path.basename(file)} sends a report again only when it was refused`, async (t) => {
    let waited = 0;
    t.mock.method(globalThis, 'setTimeout', (done, ms) => { waited += ms; setImmediate(done); });
    const log = t.mock.method(console, 'log', () => {});
    const error = t.mock.method(console, 'error', () => {});
    const printed = (print, text) => print.mock.calls.filter((call) => String(call.arguments[0]).includes(text)).length;

    for (const [replies, tries, updated, gaveUp] of [
      [[429, 200], 2, 1, 0],
      [Array(20).fill(429), 6, 0, 1],
      [[500, 200], 1, 0, 0],
      [[new Error('connect ECONNREFUSED'), 200], 1, 0, 0],
    ]) {
      waited = toLaravel.length = 0;
      log.mock.resetCalls();
      error.mock.resetCalls();
      answers = [...replies];
      steam.emit('sentOfferChanged', { id: 1, state: 3, data: (key) => ({ type: 'buy', db_id: 1 })[key] });
      await settle();
      answers = [];

      assert.strictEqual(toLaravel.length, tries, String(replies));
      for (const [url, token, method, body] of toLaravel) {
        assert.deepStrictEqual([url, token, method], [`http://127.0.0.1:8000/api/${report}`, SECRET, 'POST']);
        assert.strictEqual(JSON.parse(body).id, 1);
        assert.strictEqual(body, toLaravel[0][3]);
      }
      assert.deepStrictEqual([printed(log, 'Backend updated'), printed(error, 'Gave up')], [updated, gaveUp], String(replies));
      assert.strictEqual(printed(error, 'Error handling sentOfferChanged'), updated ? 0 : 1, String(replies)); // a failed report is logged as one
      if (gaveUp) assert.ok(waited > 60000, 'longer than the one-minute limit'); else assert.strictEqual(waited > 0, tries > 1);
    }
  });

  const item = { appid: 730, contextid: '2', assetid: '11', classid: '21', instanceid: '31', market_hash_name: 'AK' };
  const sentOffer = (type, state) => ({
    id: 1,
    state: ETradeOfferState[state],
    itemsToGive: type === 'deposit' ? [] : [item],
    itemsToReceive: type === 'deposit' ? [item] : [],
    data: (key) => ({ type, db_id: 42 })[key],
  });
  async function reportsOf(offer) {
    toLaravel.length = 0;
    answers = Array(5).fill(200);
    steamOffer = offer;
    steam.emit('sentOfferChanged', offer);
    await settle();
    answers = [];
    return toLaravel.map(([url, , method, body]) => [method, url, body && JSON.parse(body)]);
  }

  for (const state of ['Countered', 'Expired', 'Canceled', 'Declined', 'CanceledBySecondFactor']) {
    test(`${path.basename(file)} reports a sent offer that ended as ${state} once, to its own listing`, async () => {
      for (const [type, status_override] of [['deposit', 'cancelled'], ['buy', 'cancelled'], ['return', 'holding']]) {
        assert.deepStrictEqual(await reportsOf(sentOffer(type, state)), [['POST', `http://127.0.0.1:8000/api/${report}`, {
          id: 42, steam_asset_id: '11', context_id: '2', appid: 730, status_override, type,
        }]], type);
      }
    });
  }

  test(`${path.basename(file)} does not report an offer that Steam can still complete`, async () => {
    for (const state of ['InEscrow', 'InvalidItems']) assert.deepStrictEqual(await reportsOf(sentOffer('buy', state)), [], state);
  });

  test(`${path.basename(file)} credits an accepted deposit to its own listing`, async () => {
    inventory = [{ ...item, assetid: '99', tradable: true }];
    assert.deepStrictEqual(await reportsOf(sentOffer('deposit', 'Accepted')), [['POST', `http://127.0.0.1:8000/api/${report}`, {
      id: 42, steam_asset_id: '99', context_id: '2', appid: 730, classid: '21', instanceid: '31',
      trade_locked_until: null, status_override: 'holding', type: 'deposit',
    }]]);
  });

  // The bot with the real trade manager, on a fake Steam and a fake clock
  async function tradingBot(t) {
    const steamID = '76561190000000050';
    const data = path.join(__dirname, path.dirname(file), 'steam-data');
    const saved = path.join(data, `polldata_${steamID}.json`);
    const deleteSaved = () => {
      for (const made of [saved, path.join(data, 'asset_730_50_50.json')]) fs.rmSync(made, { force: true });
      if (fs.existsSync(data) && !fs.readdirSync(data).length) fs.rmdirSync(data);
    };
    const now = () => Math.floor(Date.now() / 1000);
    const steamOffers = [];
    const cancelled = [];
    const addOffer = (offer) => {
      const id = String(steamOffers.length + 1);
      steamOffers.push({ tradeofferid: id, accountid_other: 1, is_our_offer: true, trade_offer_state: ETradeOfferState.Active, time_created: now(), time_updated: now(), ...offer });
      return id;
    };
    const change = (id, state) => Object.assign(steamOffers[id - 1], { trade_offer_state: ETradeOfferState[state], time_updated: now() });
    let asked = 0;
    let answered = 0;
    const answer = async (done, body) => {
      asked++;
      await fs.promises.readFile(saved).catch(() => {}); // like the real Steam, slower than the bot reads its own file
      await sleep(20);
      answered++;
      done(null, { statusCode: 200, headers: {} }, body);
    };
    const quiet = async () => {
      let before;
      do { before = asked; await settle(); } while (asked !== before || answered !== asked);
    };
    const steamWeb = {
      steamID,
      setCookies() {},
      getSessionID: () => 'session',
      httpRequest({ uri, qs }, done) {
        if (uri.includes('/GetAssetClassInfo/')) return answer(done, { result: { success: true, 50: { classid: '50', instanceid: '50', name: 'AK' } } });
        if (uri.includes('/GetTradeOffer/')) return answer(done, { response: { offer: steamOffers[qs.tradeofferid - 1] } });
        const found = steamOffers.filter((offer) => !qs.active_only || offer.trade_offer_state === ETradeOfferState.Active || offer.time_updated >= qs.time_historical_cutoff);
        answer(done, { response: { trade_offers_sent: structuredClone(found) } });
      },
      httpRequestPost(url, { form }, done) {
        const [, id, action] = url.match(/tradeoffer\/(\w+)\/(\w+)$/);
        if (action === 'cancel') {
          cancelled.push(id);
          change(id, 'Canceled');
          return answer(done, { tradeofferid: id });
        }
        const { me, them } = JSON.parse(form.json_tradeoffer);
        const items = ({ assets }) => assets.map((asset) => ({ ...asset, classid: '50', instanceid: '50' }));
        answer(done, { tradeofferid: addOffer({ items_to_give: items(me), items_to_receive: items(them) }) });
      },
    };

    let manager, bot;
    const RealManager = require(path.join(__dirname, path.dirname(file), 'node_modules/steam-tradeoffer-manager'));
    const run = {
      saved, cancelled, addOffer, change,
      async start() {
        stubs['steam-tradeoffer-manager'] = class extends RealManager {
          constructor(options) { Object.assign(options.community, steamWeb); super(options); manager = this; }
        };
        delete require.cache[require.resolve(file)];
        bot = await start(file).finally(() => { stubs['steam-tradeoffer-manager'] = FakeSteam; });
        manager._steam.emit('webSession', 'session', ['steamLoginSecure=x||token']);
        await quiet();
      },
      async stop() {
        await quiet();
        manager.shutdown();
        bot.server.close();
      },
      async pass(ms) { t.mock.timers.tick(ms); await quiet(); },
      async send(type, db_id) {
        const body = { steam_id: '76561198000000050', asset_id: String(db_id), context_id: '2', appid: 730, type, db_id };
        assert.strictEqual((await post(`${bot.url}/send-offer`, body, SECRET)).status, 200);
        await quiet();
        return steamOffers.at(-1).tradeofferid;
      },
      reports: () => toLaravel.map(([url, , method, body]) => [method, url, JSON.parse(body)]),
    };

    deleteSaved();
    t.mock.timers.enable({ apis: ['setTimeout', 'Date'], now: 1.8e12 });
    toLaravel.length = 0;
    answers = Array(20).fill(200);
    t.after(async () => {
      answers = [];
      await run.stop();
      deleteSaved();
    });
    await run.start();
    return run;
  }
  const POLL = 30 * 1000;
  const delivered = (id) => ['POST', `http://127.0.0.1:8000/api/${report}`, {
    id, bot_status: 'delivered', listing_status: false, is_sold: true, type: 'buy', status_override: null,
  }];
  const failed = (id, type) => ['POST', `http://127.0.0.1:8000/api/${report}`, {
    id, steam_asset_id: String(id), context_id: '2', appid: 730, status_override: 'cancelled', type,
  }];

  test(`${path.basename(file)} reports offers answered after a restart once, each to its own listing`, async (t) => {
    const bot = await tradingBot(t);
    const bought = await bot.send('buy', 101);
    const deposited = await bot.send('deposit', 102);
    await bot.stop();
    await bot.start();
    assert.deepStrictEqual(bot.reports(), []);

    bot.change(bought, 'Accepted');
    bot.change(deposited, 'Declined');
    for (let poll = 0; poll < 3; poll++) await bot.pass(POLL);
    assert.deepStrictEqual(bot.reports().sort((a, b) => a[2].id - b[2].id), [delivered(101), failed(102, 'deposit')]);
  });

  test(`${path.basename(file)} reports an offer answered while it was off once`, async (t) => {
    const bot = await tradingBot(t);
    const bought = await bot.send('buy', 101);
    await bot.stop();
    bot.change(bought, 'Accepted');
    await bot.start();
    for (let poll = 0; poll < 2; poll++) await bot.pass(POLL);
    assert.deepStrictEqual(bot.reports(), [delivered(101)]);
  });

  test(`${path.basename(file)} cancels its own unanswered offers after 5 minutes, also after a restart`, async (t) => {
    const bot = await tradingBot(t);
    bot.addOffer({ items_to_give: [{ appid: 730, contextid: '2', assetid: '1', classid: '50', instanceid: '50' }] }); // sent by hand
    const first = await bot.send('buy', 101);
    await bot.pass(2 * 60 * 1000);
    await bot.stop();
    await bot.start();
    await bot.pass(3 * 60 * 1000 - POLL);
    assert.deepStrictEqual(bot.cancelled, []);
    await bot.pass(POLL);
    assert.deepStrictEqual(bot.cancelled, [first]);

    const second = await bot.send('deposit', 102);
    await bot.stop();
    await bot.pass(5 * 60 * 1000);
    await bot.start();
    assert.deepStrictEqual(bot.cancelled, [first, second]);

    for (let poll = 0; poll < 2; poll++) await bot.pass(POLL);
    assert.deepStrictEqual(bot.cancelled, [first, second]);
    assert.deepStrictEqual(bot.reports(), [failed(101, 'buy'), failed(102, 'deposit')]);
  });

  test(`${path.basename(file)} saves its offers in its own folder, outside git`, async (t) => {
    const bot = await tradingBot(t);
    const id = await bot.send('buy', 101);
    assert.strictEqual(JSON.parse(fs.readFileSync(bot.saved)).offerData[id].db_id, 101);
    execFileSync('git', ['check-ignore', bot.saved], { cwd: __dirname }); // throws when git would add it
  });
}
