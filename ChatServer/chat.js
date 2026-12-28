const http = require('http');
const express = require('express');
const { Server } = require('socket.io');
const fetch = require('node-fetch');

const app = express();
const server = http.createServer(app);

const io = new Server(server, {
  cors: {
    origin: ['http://localhost:8000', 'http://127.0.0.1:8000'],
    methods: ['GET', 'POST']
  }
});

app.use(express.json()); // JSON body parsing

// --- TRACKING OBJECTS ---
const userSockets = {};          // socket.id => { userId, username, room }
const userRoomMap = {};          // userId => roomId for chat
const auctionLeaderboards = {};  // auctionId => { username: highestBid }
const auctionBidHistory = {};    // auctionId => [{ username, bid, time }]

// --- HELPERS ---
async function saveMessageToLaravel({ senderId, receiverId, roomId, message }) {
  try {
    await fetch('http://localhost:8000/api/chat/messages', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ sender_id: senderId, receiver_id: receiverId, room_id: roomId, message })
    });
  } catch (err) {
    console.error('❌ Failed to save message to Laravel:', err);
  }
}

async function fetchUsername(userId) {
  try {
    const res = await fetch(`http://localhost:8000/api/users/${userId}/username`);
    if (res.ok) {
      const data = await res.json();
      return data.username || `User ${userId}`;
    }
  } catch (err) {
    console.error('❌ Failed to fetch username:', err);
  }
  return `User ${userId}`;
}

function getTop5(bidders) {
  return Object.entries(bidders)
    .sort((a, b) => b[1] - a[1])
    .slice(0, 5)
    .map(([username, bid]) => ({ username, bid }));
}

// --- PURCHASE NOTIFICATION ---
app.post('/emit-purchase', (req, res) => {
  const { userId, payload } = req.body;
  if (!userId || !payload) return res.status(400).send({ error: 'Missing userId or payload' });

  io.to(`user_${userId}`).emit('notification:new', { ...payload, type: 'purchase' });
  console.log(`📣 Real-time purchase notification sent to user_${userId}:`, payload);
  res.sendStatus(200);
});

// --- SOCKET CONNECTION ---
io.on('connection', (socket) => {
  console.log(`✅ Socket connected: ${socket.id}`);

  // --- CHAT LOGIC (unchanged) ---
  socket.on('global:join', ({ userId }) => {
    const room = `user_${userId}`;
    socket.join(room);
    userSockets[userId] = socket.id;
    console.log(`🌍 User ${userId} joined personal room: ${room}`);
  });

  socket.on('chat:join', ({ userId, otherUserId }) => {
    const ids = [userId, otherUserId].sort((a, b) => a - b);
    const roomId = `chat_between_${ids[0]}_${ids[1]}`;
    socket.join(roomId);
    socket.join(`user_${userId}`);
    userSockets[userId] = socket.id;
    userRoomMap[userId] = roomId;
    console.log(`👥 User ${userId} joined ${roomId} + user_${userId}`);
  });

  socket.on('chat:leave', ({ userId }) => {
    const roomId = userRoomMap[userId];
    if (roomId) {
      socket.leave(roomId);
      delete userRoomMap[userId];
      console.log(`🚪 User ${userId} left room ${roomId}`);
    }
  });

  socket.on('chat:send', async ({ senderId, senderUsername, receiverId, message }) => {
    const ids = [senderId, receiverId].sort((a, b) => a - b);
    const roomId = `chat_between_${ids[0]}_${ids[1]}`;

    io.to(roomId).emit('chat:receive', { senderId, senderUsername, message });
    io.to(`user_${receiverId}`).emit('chat:notify', { fromUserId: senderId, fromUsername: senderUsername, message });

    console.log(`📨 ${senderUsername} (${senderId}) ➜ ${receiverId} in ${roomId}: ${message}`);
    await saveMessageToLaravel({ senderId, receiverId, roomId, message });
  });

  socket.on('chat:seen', async ({ userId, otherUserId, roomId }) => {
    const seenAt = new Date().toISOString();
    socket.to(roomId).emit('chat:seen', { seenBy: userId, roomId, seenAt });
    try {
      await fetch('http://localhost:8000/api/chat/seen', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ receiver_id: userId, sender_id: otherUserId, seen_at: seenAt })
      });
    } catch (err) {
      console.error('❌ Failed to mark as seen in Laravel:', err);
    }
  });

const roomUsers = {}; // track users per auction room
const userSockets = {}; // track socket → { username, room }

// Auction join
socket.on('auction:join', ({ auctionId, username }) => {
  const room = `auction_${auctionId}`;
  const prev = userSockets[socket.id];

  // Avoid double join
  if (prev?.room === room) return;

  // Join room and track user
  socket.join(room);
  userSockets[socket.id] = { username, room };

  if (!roomUsers[room]) roomUsers[room] = {};
  roomUsers[room][socket.id] = username;

  console.log(`🏷️ ${username} (${socket.id}) joined ${room}`);

  // Notify all users in the room
  io.to(room).emit('auction:userJoined', { auctionId, username });

  // Emit full updated people list
  io.to(room).emit('auction:people', Object.values(roomUsers[room]));

  socket.emit('request-initial-data'); // optional
});

// Place bid
socket.on('auction:placeBid', ({ auctionId, newBid, bidderName, userId }) => {
  const room = `auction_${auctionId}`;
  const now = new Date();

  console.log(`💰 Bid placed: User=${bidderName} (ID=${userId}) | Auction Item ID=${auctionId} | Amount=${newBid} GSCoins | Time=${now.toLocaleString()}`);

  // Broadcast bid update
  io.to(room).emit('auction:bidUpdated', {
    auctionId,
    newBid,
    bidderName,
    userId,
    time: now.toISOString()
  });
});

// --- AUCTION ENDED (broadcast to everyone in room) ---
socket.on('auction:ended', ({ auctionId, winnerName, winningBid }) => {
  const room = `auction_${auctionId}`;
  console.log(`🏁 Auction ${auctionId} ended! Winner: ${winnerName}, Bid: ${winningBid}`);

  io.to(room).emit('auction:ended', {
    auctionId,
    winnerName,
    winningBid
  });

  // (Optional) Also announce globally to all connected users
  io.emit('global:announcement', {
    type: 'auction-ended',
    message: `Auction #${auctionId} has ended! Winner: ${winnerName} — ₱${winningBid}`
  });
});

// --- AUCTION NOTIFICATION ---
app.post('/emit-auction', (req, res) => {
  const { userId, payload, type } = req.body;

  if (!userId || !payload || !type) {
    return res.status(400).send({ error: 'Missing userId, payload, or type' });
  }

  // Send directly to the user’s personal room
  io.to(`user_${userId}`).emit('notification:auction', { type, data: payload });

  console.log(`📣 Real-time auction notification sent to user_${userId}:`, { type, payload });
  res.sendStatus(200);
});

// Emit to all users in auction room
app.post('/emit-auction-finished', (req, res) => {
  const { auctionId } = req.body;

  if (!auctionId) return res.status(400).send({ error: 'Missing auctionId' });

  const room = `auction_${auctionId}`;
  io.to(room).emit('auction_finished', { auctionId });

  console.log(`📣 [auction_finished] event sent to room: ${room}`);
  res.sendStatus(200);
});

// --- SYSTEM ANNOUNCEMENT NOTIFICATION (⚠️ ADD THIS) ---
app.post('/emit-system', (req, res) => {
  const { userId, payload } = req.body;

  if (!userId || !payload) {
    return res.status(400).send({ error: 'Missing userId or payload' });
  }

  io.to(`user_${userId}`).emit('notification:system', {
    type: 'system',
    data: payload
  });

  console.log(`📣 Real-time system announcement sent to user_${userId}:`, payload);
  res.sendStatus(200);
});

// Disconnect
socket.on('disconnect', () => {
  const user = userSockets[socket.id];
  if (!user) return;

  const { username, room } = user;
  console.log(`🔴 Disconnected: ${username} (${socket.id})`);

  // Remove user from room tracking
  if (roomUsers[room]) {
    delete roomUsers[room][socket.id];

    // Emit updated people list
    io.to(room).emit('auction:people', Object.values(roomUsers[room]));
  }

  // Notify others
  if (room?.startsWith('auction_')) {
    io.to(room).emit('auction:userLeft', { auctionId: room.replace('auction_', ''), username });
  }

  delete userSockets[socket.id];
});
});

// --- REPORT NOTIFICATION ---
app.post('/emit-report', (req, res) => {
  const { userId, payload, type } = req.body;

  if (!payload || !payload.report_id) {
    return res.status(400).send({ error: 'Invalid payload' });
  }

  io.emit('notification:new', {
    type: type || 'user_report',
    report_id: payload.report_id,
    reporter_id: payload.reporter_id,
    reporter_name: payload.reporter_name,
    report_type: payload.report_type,
    message: payload.message,
    report_link: `/admin/reports/${payload.report_id}`,
  });

  console.log(`📢 Report emitted by ${payload.reporter_name}`);
  res.sendStatus(200);
});

// --- START SERVER ---
server.listen(3000, () => {
  console.log('🚀 Socket.IO server running at http://localhost:3000');
});
