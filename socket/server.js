const express = require("express");
const http = require("http");
const { Server } = require("socket.io");
const cors = require("cors");

const app = express();
const server = http.createServer(app);

app.use(cors());
app.use(express.json());

const io = new Server(server, {
  cors: { origin: "*", methods: ["GET", "POST"] },
});

let onlineUsers = {};

io.on("connection", (socket) => {
  console.log(`[+] Connected: ${socket.id}`);

  socket.on("user_join", (data) => {
    onlineUsers[socket.id] = {
      user_id: data.user_id,
      name: data.name,
      role: data.role,
      map_id: data.map_id,
    };

    // Join room berdasarkan map
    const room = "map_" + (data.map_id || "default");
    socket.join(room);
    socket.data.room = room;

    // Broadcast hanya ke room yang sama
    io.to(room).emit(
      "online_count",
      Object.values(onlineUsers).filter((u) => u.map_id === data.map_id).length,
    );

    console.log(`[+] ${data.name} joined room: ${room}`);
  });

  // Update semua broadcast ke room
  socket.on("unit_moved", (data) => {
    socket.to(socket.data.room).emit("unit_moved", data);
  });

  socket.on("unit_added", (data) => {
    socket.to(socket.data.room).emit("unit_added", data);
  });

  socket.on("unit_deleted", (data) => {
    io.to(socket.data.room).emit("unit_deleted", { unit_id: data.unit_id });
  });

  socket.on("unit_edited", (data) => {
    socket.to(socket.data.room).emit("unit_edited", data);
  });

  socket.on("start_point_set", (data) => {
    socket.to(socket.data.room).emit("start_point_set", data);
  });

  socket.on("history_reset_all", (data) => {
    socket.to(socket.data.room).emit("history_reset_all", {});
  });

  socket.on("history_reset_unit", (data) => {
    socket.to(socket.data.room).emit("history_reset_unit", data);
  });

  socket.on("map_changed", (data) => {
    socket.broadcast.emit("map_changed", { map_id: data.map_id });
    console.log(`[~] Map changed to id: ${data.map_id}`);
  });

  // ── Playback controls ──
  socket.on("playback_load", (data) => {
    socket.broadcast.emit("playback_load", data);
    console.log(`[▶] Scenario loaded: ${data.name}`);
  });

  socket.on("playback_control", (data) => {
    socket.broadcast.emit("playback_control", data);
    console.log(`[▶] Playback ${data.action}`);
  });
});

server.listen(3000, () => {
  console.log("Socket.io server running on port 3000");
});
