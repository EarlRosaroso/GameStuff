// The shared secret comes from .env in this folder (see .env.example)
process.loadEnvFile(require('path').join(__dirname, '.env'));

const crypto = require('crypto');
const http = require('http');
const express = require('express');
const { Server } = require('socket.io');
const { token: internalToken, requireInternalToken } = require('../shared/internal-token');

const app = express();
const server = http.createServer(app);

const io = new Server(server, {
  cors: {
    origin: ['http://localhost:8000', 'http://127.0.0.1:8000'],
    methods: ['GET', 'POST']
  }
});

// Every HTTP route here is for Laravel only
app.use(requireInternalToken);
app.use(express.json()); // JSON body parsing

// --- HELPERS ---
const chatKey = crypto.createHmac('sha256', internalToken).update('chat-token').digest('hex');

// Returns the user of a token made by App\Services\ChatServer::token(), or null if it is forged, malformed or expired
function verifyToken(token) {
  if (typeof token !== 'string') return null;

  const [payload, signature] = token.split('.');
  const expected = crypto.createHmac('sha256', chatKey).update(payload).digest();
  const given = Buffer.from(signature || '', 'hex');
  if (given.length !== expected.length || !crypto.timingSafeEqual(given, expected)) return null;

  let user;
  try {
    user = JSON.parse(Buffer.from(payload, 'base64url'));
  } catch {
    return null;
  }
  const valid = Number.isSafeInteger(user?.id) && typeof user.username === 'string' && user.exp > Date.now() / 1000;
  return valid ? user : null;
}

function chatRoom(userA, userB) {
  const ids = [userA, userB].sort((a, b) => a - b);
  return `chat_between_${ids[0]}_${ids[1]}`;
}

// Each person counts once, however many tabs they have open
function sendViewerCount(room) {
  const viewers = [...io.sockets.adapter.rooms.get(room) ?? []].map((id) => io.sockets.sockets.get(id).data.user.id);
  io.to(room).emit('item:viewers', { count: new Set(viewers).size });
}

// --- SOCKET CONNECTION ---
io.use((socket, next) => {
  const token = socket.handshake.auth?.token;
  if (!token) return next(); // guest

  socket.data.user = verifyToken(token);
  next(socket.data.user ? undefined : new Error('Unauthorized'));
});

io.on('connection', (socket) => {
  const { user } = socket.data;
  const username = user?.username || 'Guest';

  // --- CHAT LOGIC (logged-in users only) ---
  if (user) {
    socket.join(`user_${user.id}`);

    let room = null; // the chat that is open on this page

    socket.on('chat:join', (data) => {
      const otherUserId = data?.otherUserId;
      if (!Number.isSafeInteger(otherUserId)) return;

      if (room) socket.leave(room);
      room = chatRoom(user.id, otherUserId);
      socket.join(room);
    });

    for (const event of ['chat:typing', 'chat:stop_typing']) {
      socket.on(event, () => {
        if (room) socket.to(room).emit(event, { username });
      });
    }

    // --- ITEM VIEWERS (logged-in users only) ---
    let itemRoom = null; // the item that is open on this page

    socket.on('item:join', (data) => {
      const itemId = data?.itemId;
      if (!Number.isSafeInteger(itemId)) return;

      const previousRoom = itemRoom;
      itemRoom = `item_${itemId}`;
      if (previousRoom === itemRoom) return; // Avoid double join

      if (previousRoom) {
        socket.leave(previousRoom);
        sendViewerCount(previousRoom);
      }
      socket.join(itemRoom);
      sendViewerCount(itemRoom);
    });

    // Unlike 'disconnecting', this runs after the socket has left its rooms
    socket.on('disconnect', () => {
      if (itemRoom) sendViewerCount(itemRoom);
    });
  }

  // --- AUCTIONS (guests may watch) ---
  socket.on('auction:join', (data) => {
    const auctionId = data?.auctionId;
    if (!Number.isSafeInteger(auctionId)) return;

    const room = `auction_${auctionId}`;
    if (socket.rooms.has(room)) return; // Avoid double join

    socket.join(room);
    io.to(room).emit('auction:userJoined', { auctionId, username });
  });

  socket.on('disconnecting', () => {
    for (const room of socket.rooms) {
      if (room.startsWith('auction_')) {
        io.to(room).emit('auction:userLeft', { auctionId: room.replace('auction_', ''), username });
      }
    }
  });
});

// --- CHAT MESSAGE (saved by Laravel) ---
app.post('/emit-chat-message', (req, res) => {
  const { senderId, senderUsername, receiverId, message } = req.body;
  if (!senderId || !receiverId || !message) {
    return res.status(400).send({ error: 'Missing senderId, receiverId or message' });
  }

  io.to(chatRoom(senderId, receiverId)).emit('chat:receive', { senderId, senderUsername, message });
  res.sendStatus(200);
});

// --- MESSAGES SEEN (saved by Laravel) ---
app.post('/emit-chat-seen', (req, res) => {
  const { seenBy, otherUserId, seenAt } = req.body;
  if (!seenBy || !otherUserId || !seenAt) {
    return res.status(400).send({ error: 'Missing seenBy, otherUserId or seenAt' });
  }

  io.to(chatRoom(seenBy, otherUserId)).emit('chat:seen', { seenBy, seenAt });
  res.sendStatus(200);
});

// --- NEW BID (saved by Laravel) ---
app.post('/emit-bid', (req, res) => {
  const { auctionId, newBid, bidderName, time } = req.body;
  if (!auctionId || !newBid || !bidderName) {
    return res.status(400).send({ error: 'Missing auctionId, newBid or bidderName' });
  }

  io.to(`auction_${auctionId}`).emit('auction:bidUpdated', { auctionId, newBid, bidderName, time });
  res.sendStatus(200);
});

// --- PURCHASE NOTIFICATION ---
app.post('/emit-purchase', (req, res) => {
  const { userId, payload } = req.body;
  if (!userId || !payload) return res.status(400).send({ error: 'Missing userId or payload' });

  io.to(`user_${userId}`).emit('notification:new', { ...payload, type: 'purchase' });
  res.sendStatus(200);
});

// --- AUCTION NOTIFICATION ---
app.post('/emit-auction', (req, res) => {
  const { userId, payload, type } = req.body;

  if (!userId || !payload || !type) {
    return res.status(400).send({ error: 'Missing userId, payload, or type' });
  }

  // Send directly to the user’s personal room
  io.to(`user_${userId}`).emit('notification:auction', { type, data: payload });
  res.sendStatus(200);
});

// Emit to all users in auction room
app.post('/emit-auction-finished', (req, res) => {
  const { auctionId } = req.body;

  if (!auctionId) return res.status(400).send({ error: 'Missing auctionId' });

  io.to(`auction_${auctionId}`).emit('auction_finished', { auctionId });
  res.sendStatus(200);
});

// --- SYSTEM ANNOUNCEMENT NOTIFICATION ---
app.post('/emit-system', (req, res) => {
  const { userId, payload } = req.body;

  if (!userId || !payload) {
    return res.status(400).send({ error: 'Missing userId or payload' });
  }

  io.to(`user_${userId}`).emit('notification:system', {
    type: 'system',
    data: payload
  });
  res.sendStatus(200);
});

// --- REPORT NOTIFICATION (sent once per admin) ---
app.post('/emit-report', (req, res) => {
  const { userId, payload, type } = req.body;

  if (!userId || !payload || !payload.report_id) {
    return res.status(400).send({ error: 'Invalid payload' });
  }

  io.to(`user_${userId}`).emit('notification:new', {
    type: type || 'user_report',
    report_id: payload.report_id,
    reporter_id: payload.reporter_id,
    reporter_name: payload.reporter_name,
    report_type: payload.report_type,
    message: payload.message,
    report_link: `/admin/reports/${payload.report_id}`,
  });
  res.sendStatus(200);
});

// --- START SERVER ---
server.listen(3000, process.env.HOST || '127.0.0.1', () => {
  console.log('🚀 Socket.IO server running at http://localhost:3000');
});
