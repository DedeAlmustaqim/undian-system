const express = require('express');
const { createServer } = require('http');
const { Server } = require('socket.io');
const cors = require('cors');

const app = express();
app.use(cors());
app.use(express.json());

const httpServer = createServer(app);

const io = new Server(httpServer, {
  cors: {
    origin: ['http://localhost:5173', 'http://localhost:5174', 'http://localhost:3000'],
    methods: ['GET', 'POST'],
    credentials: true,
  },
});

// Store active sessions per event
const sessions = new Map();

// Socket. IO Connection Handler
io.on('connection', (socket) => {
  console.log(`🔌 Client connected: ${socket. id}`);

  // Join event room
  socket.on('join: event', (eventId) => {
    const room = `event:${eventId}`;
    socket.join(room);
    console.log(`📥 ${socket.id} joined ${room}`);

    // Send current session state
    const session = sessions.get(eventId);
    if (session) {
      socket.emit('sync:state', session);
    }
  });

  // Leave event room
  socket.on('leave:event', (eventId) => {
    const room = `event:${eventId}`;
    socket.leave(room);
    console.log(`📤 ${socket. id} left ${room}`);
  });

  // Category changed
  socket.on('category:change', (data) => {
    const { eventId, category } = data;
    const room = `event:${eventId}`;

    let session = sessions.get(eventId) || {};
    session.currentCategory = category;
    session.isDrawing = false;
    session. rollingParticipants = [];
    session.winners = category?. winners || [];
    sessions.set(eventId, session);

    io.to(room).emit('category:changed', { category });
    console.log(`🎯 Category changed:  ${category?. name || 'None'}`);
  });

  // Drawing started
  socket. on('drawing:start', (data) => {
    const { eventId, category } = data;
    const room = `event:${eventId}`;

    let session = sessions.get(eventId) || {};
    session. isDrawing = true;
    session. currentCategory = category;
    session.winners = [];
    sessions.set(eventId, session);

    io.to(room).emit('drawing:started', { category });
    console.log(`🎰 Drawing started: ${category. name}`);
  });

  // Rolling animation
  socket.on('drawing:roll', (data) => {
    const { eventId, participants } = data;
    const room = `event:${eventId}`;

    let session = sessions.get(eventId) || {};
    session. rollingParticipants = participants;
    sessions.set(eventId, session);

    io.to(room).emit('participant:rolling', { participants });
  });

  // Drawing stopped
  socket.on('drawing:stop', (data) => {
    const { eventId } = data;
    const room = `event:${eventId}`;

    let session = sessions. get(eventId) || {};
    session.isDrawing = false;
    sessions.set(eventId, session);

    io.to(room).emit('drawing:stopped', {});
    console.log(`⏹️ Drawing stopped`);
  });

  // Winners selected
  socket.on('winner:selected', (data) => {
    const { eventId, categoryId, winners } = data;
    const room = `event:${eventId}`;

    let session = sessions.get(eventId) || {};
    session. isDrawing = false;
    session.winners = winners;
    session.rollingParticipants = [];
    sessions.set(eventId, session);

    io.to(room).emit('winner:announced', { categoryId, winners });
    console.log(`🏆 Winners:  ${winners.map(w => w. participant.name).join(', ')}`);
  });

  // Winner rerolled
  socket.on('winner:reroll', (data) => {
    const { eventId, categoryId, winnerIndex, newWinner } = data;
    const room = `event:${eventId}`;

    let session = sessions.get(eventId) || {};
    if (session.winners && session.winners[winnerIndex]) {
      session.winners[winnerIndex] = newWinner;
    }
    sessions.set(eventId, session);

    io.to(room).emit('winner:rerolled', { categoryId, winnerIndex, newWinner });
    console.log(`🔄 Rerolled position ${winnerIndex + 1}:  ${newWinner. participant.name}`);
  });

  // Category reset
  socket.on('category:reset', (data) => {
    const { eventId, categoryId } = data;
    const room = `event:${eventId}`;

    let session = sessions. get(eventId) || {};
    session.winners = [];
    session.isDrawing = false;
    sessions.set(eventId, session);

    io.to(room).emit('category:resetted', { categoryId });
    console.log(`🔃 Category reset`);
  });

  // Sync request
  socket.on('sync:request', (eventId) => {
    const session = sessions.get(eventId);
    socket.emit('sync:state', session || {});
  });

  // Disconnect
  socket.on('disconnect', () => {
    console. log(`❌ Client disconnected: ${socket.id}`);
  });
});

// REST API untuk emit dari Laravel
app.post('/emit', (req, res) => {
  const { eventId, event, data } = req. body;
  const room = `event:${eventId}`;

  io.to(room).emit(event, data);
  console.log(`📡 Emitted "${event}" to ${room}`);

  res.json({ success: true });
});

// Health check
app.get('/health', (req, res) => {
  res.json({
    status:  'ok',
    connections: io.engine.clientsCount,
    sessions: sessions.size,
  });
});

// Get session (for debugging)
app.get('/session/:eventId', (req, res) => {
  const session = sessions.get(parseInt(req.params. eventId));
  res.json(session || { message: 'No session' });
});

const PORT = process.env.PORT || 3001;
httpServer.listen(PORT, () => {
  console.log(`🚀 WebSocket server running on http://localhost:${PORT}`);
});