// Shared by ChatServer, BNSBot and AUCBot: load the folder's .env before requiring this file.
const crypto = require('crypto');

const token = process.env.INTERNAL_API_TOKEN;
if (!token) {
  throw new Error('INTERNAL_API_TOKEN is missing. Set the same value in this .env and in GameStuff/.env.');
}

const digest = (value) => crypto.createHash('sha256').update(value).digest();

// Express middleware: only Laravel knows the token. Hashing first gives timingSafeEqual equal lengths.
function requireInternalToken(req, res, next) {
  if (crypto.timingSafeEqual(digest(req.get('X-Internal-Token') || ''), digest(token))) return next();
  res.status(401).json({ error: 'Unauthorized' });
}

module.exports = { token, requireInternalToken };
