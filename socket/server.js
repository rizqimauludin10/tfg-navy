/**
 * Server realtime TFG (Socket.IO).
 *
 * - Setiap koneksi wajib membawa tiket yang ditandatangani aplikasi PHP.
 * - Nama, role, dan peta diambil dari tiket, bukan dari kiriman browser.
 * - Aksi pengelola hanya diteruskan bila role-nya sesuai.
 */
const crypto = require("crypto");
const fs = require("fs");
const http = require("http");
const path = require("path");
const { Server } = require("socket.io");

const PORT = Number(process.env.SOCKET_PORT) || 3000;
const ROOT = path.join(__dirname, "..");

// ── Kunci rahasia: env → .env (socket.secret) → writable/socket_secret.key ──
function loadSecret() {
  if ((process.env.SOCKET_SECRET || "").length >= 32) return process.env.SOCKET_SECRET;
  try {
    const env = fs.readFileSync(path.join(ROOT, ".env"), "utf8");
    const m = env.match(/^\s*(?:socket\.secret|SOCKET_SECRET)\s*=\s*(.+?)\s*$/m);
    const value = m ? m[1].replace(/^(['"])(.*)\1$/, "$2") : "";
    if (value.length >= 32) return value;
  } catch {}
  try {
    const value = fs.readFileSync(path.join(ROOT, "writable", "socket_secret.key"), "utf8").trim();
    if (value.length >= 32) return value;
  } catch {}
  return null;
}

function verifyToken(token) {
  const secret = loadSecret();
  if (!secret || typeof token !== "string") return null;

  const [payload, signature] = token.split(".");
  if (!payload || !signature) return null;

  const expected = crypto.createHmac("sha256", secret).update(payload).digest();
  const given = Buffer.from(signature, "base64url");
  if (given.length !== expected.length || !crypto.timingSafeEqual(given, expected)) return null;

  try {
    const user = JSON.parse(Buffer.from(payload, "base64url").toString("utf8"));
    return user.exp > Date.now() / 1000 ? user : null;
  } catch {
    return null;
  }
}

const server = http.createServer((req, res) => {
  res.writeHead(200, { "Content-Type": "text/plain" });
  res.end("TFG socket server aktif");
});

const io = new Server(server, {
  cors: { origin: "*", methods: ["GET", "POST"] },
  maxHttpBufferSize: 1e5,
});

io.use((socket, next) => {
  const user = verifyToken(socket.handshake.auth && socket.handshake.auth.token);
  if (!user) return next(new Error("unauthorized"));
  socket.data.user = user;
  socket.data.room = "map_" + (user.map_id || "default");
  next();
});

// Paparan yang sedang berjalan per peta, supaya layar yang baru dibuka ikut sinkron
const paparan = new Map();
const GRACE_MS = 15000; // presenter boleh refresh tanpa menutup paparan

function endPaparan(room) {
  const p = paparan.get(room);
  if (!p) return;
  clearTimeout(p.timer);
  paparan.delete(room);
  io.to(room).emit("paparan_tutup", {});
}

const publicState = (p) => ({ scenario_id: p.scenario_id, name: p.name, index: p.index, ms: p.ms, revision: p.revision });

// Jumlah user (bukan jumlah tab) di satu peta
function sendOnlineCount(room) {
  const ids = new Set();
  for (const id of io.sockets.adapter.rooms.get(room) || []) {
    const s = io.sockets.sockets.get(id);
    if (s) ids.add(s.data.user.uid);
  }
  io.to(room).emit("online_count", ids.size);
}

const isObject = (d) => d !== null && typeof d === "object" && !Array.isArray(d);
const num = (v, min, max) => {
  if (v === null || v === undefined || v === "") return null;
  const n = Number(v);
  return Number.isFinite(n) && n >= min && n <= max ? n : null;
};
const text = (v, max = 200) => (typeof v === "string" ? v.slice(0, max) : "");

const MANAGER = ["admin", "superadmin"];
const SUPER = ["superadmin"];

io.on("connection", (socket) => {
  const { user, room } = socket.data;
  socket.join(room);
  sendOnlineCount(room);
  console.log(`[+] ${user.name} (${user.role}) masuk ${room}`);

  socket.on("disconnect", () => {
    sendOnlineCount(room);
    const p = paparan.get(room);
    if (p && p.socketId === socket.id) p.timer = setTimeout(() => endPaparan(room), GRACE_MS);
    console.log(`[-] ${user.name} keluar ${room}`);
  });

  // Daftarkan event yang hanya boleh dari role tertentu
  const on = (event, roles, handler) => {
    socket.on(event, (data) => {
      if (roles && !roles.includes(user.role)) return;
      handler(isObject(data) ? data : {});
    });
  };

  // ── Unit ──
  on("unit_moved", null, (d) => {
    const google = d.map_mode === "google";
    const a = google ? num(d.lat, -90, 90) : num(d.pos_x, 0, 1);
    const b = google ? num(d.lng, -180, 180) : num(d.pos_y, 0, 1);
    const unitId = num(d.unit_id, 1, Number.MAX_SAFE_INTEGER);
    if (a === null || b === null || unitId === null) return;

    socket.to(room).emit("unit_moved", {
      unit_id: unitId,
      name: text(d.name),
      type_name: text(d.type_name),
      color: /^#[0-9a-f]{6}$/i.test(d.color) ? d.color : "#00cfff",
      pos_x: google ? null : a,
      pos_y: google ? null : b,
      lat: google ? a : null,
      lng: google ? b : null,
      prev_x: num(d.prev_x, 0, 1),
      prev_y: num(d.prev_y, 0, 1),
      is_final: d.is_final === true,
      has_start_point: d.has_start_point ? 1 : 0,
      map_mode: google ? "google" : "custom",
      moved_by: user.name,
      timestamp: new Date().toISOString(),
    });
  });

  on("unit_added", MANAGER, (d) => socket.to(room).emit("unit_added", { name: text(d.name) }));
  on("unit_deleted", MANAGER, (d) => socket.to(room).emit("unit_deleted", { unit_id: d.unit_id }));
  on("unit_edited", MANAGER, (d) =>
    socket.to(room).emit("unit_edited", {
      unit_id: d.unit_id,
      name: text(d.name),
      description: text(d.description, 5000),
      side: ["kawan", "lawan", "netral"].includes(d.side) ? d.side : undefined,
    }),
  );
  on("start_point_set", MANAGER, (d) =>
    socket.to(room).emit("start_point_set", { unit_id: d.unit_id, name: text(d.name) }),
  );

  // ── History & peta ──
  on("history_reset_unit", MANAGER, (d) =>
    socket.to(room).emit("history_reset_unit", { unit_id: d.unit_id }),
  );
  on("history_reset_all", SUPER, () => socket.broadcast.emit("history_reset_all", {}));
  on("map_changed", SUPER, () => {
    for (const r of [...paparan.keys()]) endPaparan(r);
    socket.broadcast.emit("map_changed", {});
  });

  // ── Paparan: pengelola yang memimpin, layar lain mengikuti ──
  on("paparan_fase", MANAGER, (d) => {
    const scenarioId = num(d.scenario_id, 1, Number.MAX_SAFE_INTEGER);
    const index = num(d.index, 0, 1000);
    if (scenarioId === null || index === null) return;

    const old = paparan.get(room);
    if (old) clearTimeout(old.timer);
    const state = {
      scenario_id: scenarioId,
      name: text(d.name),
      index: Math.floor(index),
      ms: num(d.ms, 0, 60000) ?? 0,
      revision: num(d.revision, 0, Number.MAX_SAFE_INTEGER) ?? 0,
      socketId: socket.id,
    };
    paparan.set(room, state);
    socket.to(room).emit("paparan_fase", publicState(state));
  });

  on("paparan_tutup", MANAGER, () => {
    const p = paparan.get(room);
    if (p && p.socketId === socket.id) endPaparan(room);
  });

  // Layar yang baru dibuka menanyakan paparan yang sedang jalan (tanpa animasi)
  on("paparan_sync", null, () => {
    const p = paparan.get(room);
    if (p) socket.emit("paparan_fase", { ...publicState(p), ms: 0 });
    else socket.emit("paparan_kosong", {});
  });
});

server.listen(PORT, "0.0.0.0", () => {
  console.log(`Socket.io server jalan di port ${PORT}`);
  if (!loadSecret()) {
    console.log("Kunci socket belum ada. Akan dibuat otomatis saat user pertama membuka aplikasi.");
  }
});
