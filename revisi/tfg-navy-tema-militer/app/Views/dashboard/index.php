<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.canvas-wrap {
    cursor: default;
    position: relative;
}

#mapCanvas {
    position: absolute;
    top: 0;
    left: 0;
}

/* Popup unit */
.unit-popup {
    position: absolute;
    background: #22313D;
    border: 1px solid #F2B23344;
    border-radius: 3px;
    padding: 12px 14px;
    width: 230px;
    box-sizing: border-box;
    box-shadow: 0 6px 24px #00000066;
    z-index: 50;
    display: none;
}

.popup-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

.popup-name {
    font-size:14px;
    font-weight: 500;
    color: #F2B233;
}

.popup-close {
    color: #A9BBC7;
    cursor: pointer;
    font-size:16px;
    line-height: 1;
}

.popup-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 3px;
}

.popup-key {
    font-size:13px;
    color: #A9BBC7;
}

.popup-val {
    font-size:13px;
    color: #A9BBC7;
}

.popup-divider {
    height: 0.5px;
    background: #3D5262;
    margin: 7px 0;
}

.popup-actions {
    display: flex;
    gap: 6px;
    margin-top: 8px;
    width: 100%;
}

.popup-btn {
    flex: 1;
    font-size:13px;
    padding: 6px 0;
    border-radius: 3px;
    cursor: pointer;
    text-align: center;
    border: 1px solid;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    box-sizing: border-box;
    width: 100%;
}

.popup-btn-edit {
    background: #F2B23315;
    color: #F2B233;
    border-color: #F2B23344;
}

.popup-btn-edit:hover {
    background: #F2B23325;
}

.popup-btn-del {
    background: #FF8A7815;
    color: #FF8A78;
    border-color: #FF8A7844;
}

.popup-btn-del:hover {
    background: #FF8A7825;
}

.popup-btn-start {
    background: #6FCB8B15;
    color: #6FCB8B;
    border-color: #6FCB8B44;
}

.popup-btn-start:hover {
    background: #6FCB8B25;
}

.gmap-label {
    background: #22313D;
    border: 1px solid #3D5262;
    border-radius: 3px;
    padding: 2px 6px;
    margin-top: 42px;
    font-family: 'Barlow', sans-serif;
    font-weight: 500;
    pointer-events: none;
    white-space: nowrap;
    box-shadow: 0 1px 3px #10263B44;
}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="canvas-wrap" id="canvasWrap">

    <!-- Fullscreen & Map Name Badge -->
    <div class="fs-badge" id="fsBadge">FULLSCREEN MAP MODE</div>
    <div class="map-badge" id="mapBadge" style="display:none; color:#F2B233;"></div>

    <!-- No map placeholder -->
    <div class="no-map" id="noMap" style="display:none;">
        <i class="fa fa-map"></i>
        <p>BELUM ADA PETA</p>
        <?php if (session()->get('role') === 'superadmin'): ?>
        <a href="/map-settings" style="font-size:14px;color:#F2B233;border:1px solid #F2B23344;
                padding:5px 14px;border-radius: 3px;text-decoration:none;margin-top:4px;">
            Setup Peta
        </a>
        <?php endif; ?>
    </div>

    <!-- Mode 1: Custom Map Canvas (Fabric.js) -->
    <canvas id="mapCanvas"></canvas>

    <!-- Mode 2: Google Maps Container -->
    <div id="googleMapContainer" style="position:absolute;inset:0;display:none;z-index:1;"></div>

    <!-- Popup Info Unit (Berfungsi untuk Custom Map & Google Maps) -->
    <div class="unit-popup" id="unitPopup" style="display:none;z-index:20;">
        <div class="popup-header">
            <span class="popup-name" id="popupName">—</span>
            <span class="popup-close" onclick="closePopup()">×</span>
        </div>

        <!-- Type & Posisi (Label otomatis berganti Pos X/Y atau Lat/Lng di JS) -->
        <div class="popup-row">
            <span class="popup-key">Jenis</span>
            <span class="popup-val" id="popupType">—</span>
        </div>
        <div class="popup-row">
            <span class="popup-key" id="popupLabelX">Pos X</span>
            <span class="popup-val" id="popupX">—</span>
        </div>
        <div class="popup-row">
            <span class="popup-key" id="popupLabelY">Pos Y</span>
            <span class="popup-val" id="popupY">—</span>
        </div>

        <div class="popup-divider"></div>

        <!-- Deskripsi Unit -->
        <div id="popupDescWrap" style="margin-bottom:8px;display:none;">
            <div style="font-size:13px;color:#A9BBC7;margin-bottom:4px;">DESKRIPSI</div>
            <div id="popupDesc" style="font-size:14px;color:#A9BBC7;line-height:1.5;
                background:#18242E;border:1px solid #3D5262;
                border-radius: 3px;padding:7px 9px;
                max-height:80px;overflow-y:auto;
                word-break:break-word;">
            </div>
        </div>

        <div class="popup-divider"></div>

        <!-- Waktu Update & Status Titik Awal -->
        <div class="popup-row">
            <span class="popup-key">Update</span>
            <span class="popup-val" id="popupTime">—</span>
        </div>
        <div style="margin-top:4px;margin-bottom:6px;">
            <span style="font-size:13px;" id="popupStartLabel">—</span>
        </div>

        <!-- Tombol Aksi (Khusus Admin & Superadmin) -->
        <?php if (in_array(session()->get('role'), ['admin','superadmin'])): ?>
        <div class="popup-actions">
            <div class="popup-btn popup-btn-edit" id="popupBtnEdit">
                <i class="fa fa-pen" style="font-size:13px;"></i> Edit
            </div>
            <div class="popup-btn popup-btn-del" id="popupBtnDel">
                <i class="fa fa-trash" style="font-size:13px;"></i> Hapus
            </div>
        </div>
        <div style="margin-top:6px;">
            <div class="popup-btn popup-btn-start" id="popupBtnStart">
                <i class="fa fa-flag" style="font-size:13px;"></i> Set Titik Awal
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Zoom Controls (Khusus Custom Map) -->
    <div class="zoom-ctrl" id="zoomControls">
        <div class="zoom-btn" id="zoomIn">+</div>
        <div class="zoom-level" id="zoomLevel">100%</div>
        <div class="zoom-btn" id="zoomOut">−</div>
        <div class="zoom-btn" id="zoomReset">
            <i class="fa fa-expand" style="font-size:13px;"></i>
        </div>
    </div>

    <!-- Toggle Trail Button -->
    <div id="trailControl" style="position:absolute;bottom:16px;left:56px;z-index:10;">
        <div id="btnTrail" onclick="toggleTrail()" style="background:#22313DE6;border:1px solid #F2B23344;border-radius: 3px;
            padding:5px 10px;font-size:13px;color:#F2B233;cursor:pointer;
            display:flex;align-items:center;gap:5px;white-space:nowrap;">
            <i class="fa fa-route" style="font-size:13px;"></i> Trail
        </div>
    </div>

    <!-- Pan Hint (Khusus Custom Map) -->
    <div id="panHint" style="position:absolute;top:10px;right:16px;z-index:10;
            background:#22313DE6;border:1px solid #3D5262;
            border-radius: 3px;padding:4px 10px;font-size:13px;
            color:#F2B233;display:flex;align-items:center;gap:5px;">
        <i class="fa fa-hand" style="font-size:13px;"></i>
        Tarik area kosong untuk geser peta, klik unit untuk info
    </div>

    <!-- Quick Link Pengaturan Peta (Khusus Superadmin) -->
    <?php if (session()->get('role') === 'superadmin'): ?>
    <div class="upload-hint" onclick="window.location='/map-settings'">
        <i class="fa fa-cog" style="font-size:13px;"></i> Pengaturan Peta
    </div>
    <?php endif; ?>

</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// ════════════════════════════════════════════════════════════════
// KONFIGURASI & VARIABEL GLOBAL
// ════════════════════════════════════════════════════════════════
const ROLE = <?= js_value(session()->get('role')) ?>;
const USER_ID = <?= session()->get('user_id') ?>;
const UNAME = <?= js_value(session()->get('name')) ?>;
const CAN_EDIT = ['admin', 'superadmin'].includes(ROLE);

const wrap = document.getElementById('canvasWrap');
const noMap = document.getElementById('noMap');
const badge = document.getElementById('mapBadge');

// Mode saat ini: 'custom' | 'google'
let currentMode = 'custom';
let mapData = null;

// Custom Map (Fabric.js)
let canvas = null;
let bgImage = null;
let zoomLevel = 1;
let unitObjs = {};
let trailLines = {};
let activePopupId = null;
let unitLoadId = 0; // penanda muat unit terbaru, mencegah icon dobel
let trailVisible = true;

// Google Maps
let gmap = null;
let gmapMarkers = {};
let gmapOverlay = null;

// Warna & bentuk per pihak, sama dengan halaman Susun dan Paparan
const SIDES = {
    kawan: {
        name: 'Kawan',
        color: '#1459A8',
        w: 60,
        h: 44,
        angle: 0
    },
    lawan: {
        name: 'Lawan',
        color: '#B92B1A',
        w: 46,
        h: 46,
        angle: 45
    },
    netral: {
        name: 'Netral',
        color: '#2F6B3C',
        w: 48,
        h: 48,
        angle: 0
    },
};
const sideOf = (unit) => SIDES[unit.side] || SIDES.kawan;
const sideOptions = (selected = 'kawan') => Object.keys(SIDES).map((k) =>
    `<option value="${k}" ${k === selected ? 'selected' : ''}>${SIDES[k].name}</option>`).join('');

// Konstanta
const MIN_ZOOM = 0.3;
const MAX_ZOOM = 3;
const ZOOM_STEP = 0.15;
const MAX_TRAIL = 15; // Maksimal jejak langkah yang disimpan

// ════════════════════════════════════════════════════════════════
// INISIALISASI PETA AKTIF
// ════════════════════════════════════════════════════════════════
async function loadMap() {
    try {
        const res = await axios.get('/api/map/active');
        const map = res.data.map;

        if (!map) {
            if (noMap) noMap.style.display = 'flex';
            return;
        }

        mapData = map;
        currentMode = map.map_type || 'custom';

        if (noMap) noMap.style.display = 'none';
        if (badge) {
            badge.style.display = 'block';
            badge.textContent = map.name.toUpperCase();
        }

        if (currentMode === 'google') {
            await initGoogleMap(map);
        } else {
            await initCustomMap(map);
        }

    } catch (e) {
        toastr.error(e.message || 'Gagal memuat peta.');
        console.error('Gagal load peta:', e);
    }
}

// ════════════════════════════════════════════════════════════════
// MODE 1: CUSTOM MAP (FABRIC.JS)
// ════════════════════════════════════════════════════════════════
async function initCustomMap(map) {
    const gmapEl = document.getElementById('googleMapContainer');
    const canvasEl = document.getElementById('mapCanvas');
    const zoomCtrl = document.getElementById('zoomControls');
    const panHint = document.getElementById('panHint');

    if (gmapEl) gmapEl.style.display = 'none';
    if (canvasEl) canvasEl.style.display = 'block';
    if (zoomCtrl) zoomCtrl.style.display = 'flex';
    if (panHint) panHint.style.display = 'flex';

    initCanvas();

    await new Promise((resolve) => {
        loadBgImage(map.image_path, resolve);
    });

    await loadUnitsCustom();
    await loadTrailsCustom();
}

function initCanvas() {
    const w = wrap ? wrap.offsetWidth : 800;
    const h = wrap ? wrap.offsetHeight : 600;
    if (canvas) canvas.dispose();

    canvas = new fabric.Canvas('mapCanvas', {
        width: w,
        height: h,
        selection: false,
        preserveObjectStacking: true,
        enablePointerEvents: true, // mouse dan layar sentuh lewat jalur yang sama
    });

    let isPanning = false;
    let lastPanX = 0;
    let lastPanY = 0;

    canvas.on('mouse:down', (opt) => {
        const e = opt.e;
        // Tarik area kosong untuk menggeser peta
        if (!opt.target || e.altKey || e.button === 1) {
            closePopup();
            isPanning = true;
            lastPanX = e.clientX;
            lastPanY = e.clientY;
            canvas.defaultCursor = 'grabbing';
            canvas.setCursor('grabbing');
            e.preventDefault();
            return;
        }
    });

    canvas.on('mouse:move', (opt) => {
        if (!isPanning) return;
        const e = opt.e;
        const dx = e.clientX - lastPanX;
        const dy = e.clientY - lastPanY;
        lastPanX = e.clientX;
        lastPanY = e.clientY;

        const vpt = canvas.viewportTransform;
        vpt[4] += dx;
        vpt[5] += dy;

        canvas.forEachObject((obj) => obj.setCoords());
        canvas.requestRenderAll();
    });

    canvas.on('mouse:up', () => {
        if (isPanning) {
            isPanning = false;
            canvas.defaultCursor = 'default';
            canvas.setCursor('default');
            canvas.forEachObject((obj) => obj.setCoords());
            canvas.requestRenderAll();
        }
    });

    canvas.on('mouse:out', () => {
        if (isPanning) {
            isPanning = false;
            canvas.defaultCursor = 'default';
        }
    });

    canvas.on('mouse:wheel', (opt) => {
        opt.e.preventDefault();
        opt.e.stopPropagation();
        zoomLevel = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, zoomLevel * Math.exp(-opt.e.deltaY * 0.0015)));
        canvas.zoomToPoint(new fabric.Point(opt.e.offsetX, opt.e.offsetY), zoomLevel);
        updateZoomLabel();
    });
}

function loadBgImage(path, callback) {
    fabric.Image.fromURL('/' + path, (img) => {
        const w = wrap.offsetWidth;
        const h = wrap.offsetHeight;
        const scale = Math.min(w / img.width, h / img.height);

        img.set({
            left: (w - img.width * scale) / 2,
            top: (h - img.height * scale) / 2,
            scaleX: scale,
            scaleY: scale,
            selectable: false,
            evented: false,
            hasBorders: false,
            hasControls: false,
        });

        if (bgImage) canvas.remove(bgImage); // buang gambar lama saat ukuran berubah
        bgImage = img;
        canvas.add(img);
        canvas.sendToBack(img);

        window.mapMeta = {
            left: img.left,
            top: img.top,
            width: img.width * scale,
            height: img.height * scale,
        };

        canvas.renderAll();
        updateZoomLabel();
        if (callback) callback();
    }, {
        crossOrigin: 'anonymous'
    });
}

function canvasToPercent(x, y) {
    const m = window.mapMeta;
    if (!m) return {
        px: 0.5,
        py: 0.5
    };
    return {
        px: Math.min(1, Math.max(0, (x - m.left) / m.width)),
        py: Math.min(1, Math.max(0, (y - m.top) / m.height)),
    };
}

function percentToCanvas(px, py) {
    const m = window.mapMeta;
    if (!m) return {
        x: 0,
        y: 0
    };
    return {
        x: m.left + px * m.width,
        y: m.top + py * m.height,
    };
}

async function loadUnitsCustom() {
    try {
        const res = await axios.get('/api/units');
        const units = res.data.units;
        const loadId = ++unitLoadId;
        if (canvas) {
            Object.values(unitObjs).forEach((o) => canvas.remove(o));
        }
        unitObjs = {};
        await Promise.all(units.map((u) => addUnitToCanvas(u, loadId)));
        if (loadId !== unitLoadId) return;
        updateStats(units);
        updateSidebarList(units);
        updateFilterChips(units);
        if (canvas) canvas.renderAll();
    } catch (e) {
        console.error('Gagal load units custom:', e);
    }
}

function addUnitToCanvas(unit, loadId = unitLoadId) {
    const pos = percentToCanvas(parseFloat(unit.pos_x), parseFloat(unit.pos_y));
    const size = 52;
    const color = sideOf(unit).color;

    return new Promise((resolve) => fabric.Image.fromURL(
        unit.icon_path ? '/' + unit.icon_path : '',
        (img) => {
            // Unit sudah dimuat ulang selagi icon ini diunduh
            if (loadId !== unitLoadId) return resolve();

            const side = sideOf(unit);
            const circle = new fabric.Rect({
                width: side.w,
                height: side.h,
                angle: side.angle,
                fill: '#ffffff',
                stroke: color,
                strokeWidth: 4,
                strokeLineJoin: 'round',
                originX: 'center',
                originY: 'center',
            });

            const label = new fabric.Text(unit.name, {
                fontSize: 14,
                fontWeight: 600,
                fill: '#FFFFFF',
                originX: 'center',
                originY: 'top',
                top: size / 2 + 8,
                fontFamily: 'Barlow, sans-serif',
                backgroundColor: '#14202A',
                padding: 2,
            });

            let items = [circle, label];
            if (img && img.width > 0) {
                img.set({
                    scaleX: (size * 0.62) / img.width,
                    scaleY: (size * 0.62) / img.height,
                    originX: 'center',
                    originY: 'center',
                });
                items = [circle, img, label];
            } else {
                const abbr = new fabric.Text(
                    unit.type_name ? unit.type_name.substring(0, 3) : '?', {
                        fontSize: 14,
                        fill: color,
                        fontWeight: 'bold',
                        originX: 'center',
                        originY: 'center',
                        fontFamily: 'Barlow, sans-serif',
                    }
                );
                items = [circle, abbr, label];
            }

            const group = new fabric.Group(items, {
                left: pos.x,
                top: pos.y,
                originX: 'center',
                originY: 'center',
                selectable: true,
                hasControls: false,
                hasBorders: false,
                lockRotation: true,
                data: {
                    id: unit.id,
                    unit_id: unit.id,
                    name: unit.name,
                    description: unit.description || '',
                    type_name: unit.type_name,
                    color: color,
                    side: unit.side,
                    pos_x: unit.pos_x,
                    pos_y: unit.pos_y,
                    updated_at: unit.updated_at,
                    has_start_point: parseInt(unit.has_start_point, 10) || 0,
                },
            });

            // Klik (tanpa menggeser) membuka info unit
            let downAt = null;
            group.on('mousedown', (opt) => {
                downAt = [opt.e.clientX, opt.e.clientY];
            });
            group.on('mouseup', (opt) => {
                if (!downAt) return;
                const moved = Math.hypot(opt.e.clientX - downAt[0], opt.e.clientY - downAt[1]);
                downAt = null;
                if (moved < 5) showPopup(group.data, opt.e);
                else closePopup();
            });

            // Realtime moving
            let lastEmit = 0;
            group.on('moving', () => {
                // Maksimal 20 kiriman per detik supaya jaringan tidak penuh
                const now = Date.now();
                if (now - lastEmit < 50) return;
                lastEmit = now;

                const {
                    px,
                    py
                } = canvasToPercent(group.left, group.top);
                if (socket && socket.connected) {
                    socket.emit('unit_moved', {
                        unit_id: unit.id,
                        name: unit.name,
                        type_name: unit.type_name,
                        color: color,
                        pos_x: px,
                        pos_y: py,
                        moved_by: UNAME,
                        timestamp: new Date().toISOString(),
                        is_final: false,
                        has_start_point: 0,
                        prev_x: null,
                        prev_y: null,
                        map_mode: 'custom',
                    });
                }
            });

            // Drag selesai (final): simpan dulu, baru diumumkan ke layar lain
            group.on('modified', async () => {
                const {
                    px: newPx,
                    py: newPy
                } = canvasToPercent(group.left, group.top);
                const prevPx = parseFloat(group.data.pos_x);
                const prevPy = parseFloat(group.data.pos_y);
                const hasStart = parseInt(group.data.has_start_point, 10) === 1;

                const announce = (x, y, isFinal) => {
                    if (!socket || !socket.connected) return;
                    socket.emit('unit_moved', {
                        unit_id: unit.id,
                        name: group.data.name,
                        type_name: unit.type_name,
                        color: color,
                        pos_x: x,
                        pos_y: y,
                        prev_x: prevPx,
                        prev_y: prevPy,
                        is_final: isFinal,
                        has_start_point: hasStart ? 1 : 0,
                        map_mode: 'custom',
                    });
                };

                group.data.pos_x = newPx;
                group.data.pos_y = newPy;

                const failed = await savePosition(unit.id, {
                    pos_x: newPx,
                    pos_y: newPy
                });
                if (failed) {
                    // Gagal tersimpan: kembalikan di semua layar supaya tetap sama
                    group.data.pos_x = prevPx;
                    group.data.pos_y = prevPy;
                    const back = percentToCanvas(prevPx, prevPy);
                    group.set({
                        left: back.x,
                        top: back.y
                    });
                    group.setCoords();
                    canvas.requestRenderAll();
                    announce(prevPx, prevPy, false);
                    toastr.error(`${group.data.name} dikembalikan: ${failed}`);
                    return;
                }

                group.data.updated_at = new Date().toISOString();
                const dist = Math.abs(newPx - prevPx) + Math.abs(newPy - prevPy);
                if (dist > 0.001 && hasStart) {
                    addTrailPoint(unit.id, prevPx, prevPy, newPx, newPy, color);
                }
                addHistoryEntry(group.data.name, unit.type_name, newPx, newPy, null, 'custom');
                announce(newPx, newPy, true);
            });

            canvas.add(group);
            unitObjs[unit.id] = group;
            canvas.renderAll();
            resolve();
        }, {
            crossOrigin: 'anonymous'
        }
    ));
}

// Simpan posisi (custom & Google). Hasil: null bila berhasil, pesan bila gagal.
async function savePosition(unitId, position) {
    try {
        await axios.post('/api/units/update-pos/' + unitId, position);
        return null;
    } catch (e) {
        console.error('Gagal simpan posisi:', e);
        return apiError(e, 'posisi gagal disimpan.');
    }
}

// ── Trail Logic (Custom Map) ──
async function loadTrailsCustom() {
    try {
        const res = await axios.get('/api/units/trails');
        const history = res.data.history || [];

        const grouped = {};
        history.forEach((h) => {
            if (!grouped[h.unit_id]) grouped[h.unit_id] = [];
            grouped[h.unit_id].push(h);
        });

        clearAllTrails();

        Object.keys(grouped).forEach((unitId) => {
            const points = grouped[unitId].slice(0, MAX_TRAIL + 1).reverse();
            const unitObj = unitObjs[unitId];
            const color = unitObj ? unitObj.data.color : '#F2B233';

            if (unitObj && parseInt(unitObj.data.has_start_point, 10) === 1) {
                drawTrail(unitId, points, color);
            }
        });

        if (canvas) canvas.renderAll();
    } catch (e) {
        console.error('Gagal load trail custom:', e);
    }
}

function drawTrail(unitId, points, color = '#F2B233') {
    if (points.length < 2) return;
    const key = String(unitId);
    clearTrail(key);
    trailLines[key] = [];

    for (let i = 0; i < points.length - 1; i++) {
        const fromPx = parseFloat(points[i].pos_x);
        const fromPy = parseFloat(points[i].pos_y);
        const toPx = parseFloat(points[i + 1].pos_x);
        const toPy = parseFloat(points[i + 1].pos_y);

        const dist = Math.abs(toPx - fromPx) + Math.abs(toPy - fromPy);
        if (dist < 0.001) continue;

        const from = percentToCanvas(fromPx, fromPy);
        const to = percentToCanvas(toPx, toPy);
        const opacity = 0.3 + (i / points.length) * 0.6;

        const line = new fabric.Line([from.x, from.y, to.x, to.y], {
            stroke: color,
            strokeWidth: 2.5,
            strokeDashArray: [10, 5],
        shadow: 'rgba(255,255,255,0.9) 0 0 3px',
            opacity: opacity,
            selectable: false,
            evented: false,
            visible: trailVisible,
        });

        canvas.add(line);
        canvas.sendToBack(line);
        if (bgImage) canvas.sendToBack(bgImage);
        trailLines[key].push(line);
    }
}

function addTrailPoint(unitId, fromX, fromY, toX, toY, color = '#F2B233') {
    const key = String(unitId);
    if (!trailLines[key]) trailLines[key] = [];

    const from = percentToCanvas(fromX, fromY);
    const to = percentToCanvas(toX, toY);

    const line = new fabric.Line([from.x, from.y, to.x, to.y], {
        stroke: color,
        strokeWidth: 2.5,
        strokeDashArray: [10, 5],
        shadow: 'rgba(255,255,255,0.9) 0 0 3px',
        opacity: 0.5,
        selectable: false,
        evented: false,
        visible: trailVisible,
    });

    canvas.add(line);
    canvas.sendToBack(line);
    if (bgImage) canvas.sendToBack(bgImage);

    trailLines[key].push(line);

    if (trailLines[key].length > MAX_TRAIL) {
        const old = trailLines[key].shift();
        canvas.remove(old);
    }

    canvas.renderAll();
}

function clearTrail(unitId) {
    const key = String(unitId);
    if (trailLines[key]) {
        trailLines[key].forEach((l) => canvas.remove(l));
        trailLines[key] = [];
        delete trailLines[key];
    }
    if (canvas) canvas.renderAll();
}

function clearAllTrails() {
    Object.keys(trailLines).forEach((key) => clearTrail(key));
    trailLines = {};
}

// ════════════════════════════════════════════════════════════════
// MODE 2: GOOGLE MAPS MODE
// ════════════════════════════════════════════════════════════════
async function initGoogleMap(map) {
    const gmapEl = document.getElementById('googleMapContainer');
    const canvasEl = document.getElementById('mapCanvas');
    const zoomCtrl = document.getElementById('zoomControls');
    const panHint = document.getElementById('panHint');

    if (canvasEl) canvasEl.style.display = 'none';
    if (gmapEl) gmapEl.style.display = 'block';
    if (zoomCtrl) zoomCtrl.style.display = 'none';
    if (panHint) panHint.style.display = 'none';

    await loadGoogleMapsScript(map.gmap_api_key);

    const container = document.getElementById('googleMapContainer');
    gmap = new google.maps.Map(container, {
        center: {
            lat: parseFloat(map.gmap_lat || 0),
            lng: parseFloat(map.gmap_lng || 0)
        },
        zoom: parseInt(map.gmap_zoom || 12),
        mapTypeId: 'roadmap',
        disableDefaultUI: false,
        styles: [],
    });

    initGmapOverlay();

    await loadUnitsGoogleMap();
    await loadTrailsGoogleMap();
}

function initGmapOverlay() {
    if (!gmapOverlay && gmap && window.google && window.google.maps) {
        gmapOverlay = new google.maps.OverlayView();
        gmapOverlay.draw = function() {};
        gmapOverlay.setMap(gmap);
    }
}

function loadGoogleMapsScript(apiKey) {
    return new Promise((resolve, reject) => {
        if (window.google && window.google.maps) {
            resolve();
            return;
        }
        window.initGoogleMapsCallback = resolve;
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(apiKey)}&callback=initGoogleMapsCallback`;
        script.async = true;
        script.defer = true;
        script.onerror = () => reject(new Error('Google Maps tidak bisa dimuat. Periksa koneksi internet.'));
        document.head.appendChild(script);
    });
}

async function loadUnitsGoogleMap() {
    try {
        const res = await axios.get('/api/units');
        const units = res.data.units;

        Object.values(gmapMarkers).forEach((m) => {
            m.marker.setMap(null);
            if (m.trail) m.trail.setMap(null);
        });
        gmapMarkers = {};

        units.forEach((unit) => {
            unit.has_start_point = parseInt(unit.has_start_point, 10) || 0;
            addUnitToGoogleMap(unit);
        });

        updateStats(units);
        updateSidebarList(units);
        updateFilterChips(units);
    } catch (e) {
        console.error('Gagal load units Google Maps:', e);
    }
}

// ── Load Jejak Pergerakan Google Maps dari Database (Saat Refresh) ──
async function loadTrailsGoogleMap() {
    try {
        const res = await axios.get('/api/units/trails');
        const history = (res.data && res.data.history) ? res.data.history : [];

        const grouped = {};
        history.forEach((h) => {
            if (!grouped[h.unit_id]) grouped[h.unit_id] = [];
            grouped[h.unit_id].push(h);
        });

        Object.keys(gmapMarkers).forEach((unitId) => {
            const obj = gmapMarkers[unitId];
            if (!obj) return;

            const hasStart = parseInt(obj.unit.has_start_point, 10) === 1;
            if (!hasStart) {
                obj.trail.setMap(null);
                obj.trail.setPath([]);
                return;
            }

            const unitHistory = grouped[unitId] || [];
            const path = [];

            if (unitHistory.length > 0) {
                // Ambil riwayat terbaru hingga MAX_TRAIL dan urutkan kronologis (terlama ke terbaru)
                const rawPoints = unitHistory.slice(0, MAX_TRAIL).reverse();

                rawPoints.forEach((pt) => {
                    if (pt.lat !== null && pt.lat !== undefined && pt.lng !== null && pt.lng !==
                        undefined) {
                        const lat = parseFloat(pt.lat);
                        const lng = parseFloat(pt.lng);
                        // Abaikan koordinat default canvas (0.5) atau invalid
                        if (!isNaN(lat) && !isNaN(lng) && !(lat === 0.5 && lng === 0.5)) {
                            path.push(new google.maps.LatLng(lat, lng));
                        }
                    }
                });
            }

            // Pastikan posisi marker saat ini terhubung di ujung jejak
            if (obj.unit.lat && obj.unit.lng) {
                const curLatLng = new google.maps.LatLng(parseFloat(obj.unit.lat), parseFloat(obj.unit
                    .lng));
                if (path.length === 0) {
                    path.push(curLatLng);
                } else {
                    const lastPoint = path[path.length - 1];
                    if (Math.abs(lastPoint.lat() - curLatLng.lat()) > 0.00001 || Math.abs(lastPoint.lng() -
                            curLatLng.lng()) > 0.00001) {
                        path.push(curLatLng);
                    }
                }
            }

            obj.trail.setPath(path);
            if (hasStart && trailVisible && path.length >= 2) {
                obj.trail.setMap(gmap);
            } else {
                obj.trail.setMap(null);
            }
        });
    } catch (e) {
        console.error('Gagal load trail Google Maps:', e);
    }
}

function createGmapMarkerIcon(unit, color, onReady) {
    const size = 46;
    const canvasEl = document.createElement('canvas');
    canvasEl.width = size;
    canvasEl.height = size;
    const ctx = canvasEl.getContext('2d');

    function renderBackground() {
        const side = sideOf(unit);
        const w = side.w * 0.62;
        const h = side.h * 0.62;
        ctx.clearRect(0, 0, size, size);
        ctx.save();
        ctx.translate(size / 2, size / 2);
        ctx.rotate(side.angle * Math.PI / 180);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(-w / 2, -h / 2, w, h);
        ctx.lineWidth = 3;
        ctx.lineJoin = 'round';
        ctx.strokeStyle = color;
        ctx.strokeRect(-w / 2, -h / 2, w, h);
        ctx.restore();
    }

    renderBackground();

    if (unit.icon_path) {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            renderBackground();
            const iconSize = size * 0.5;
            const offset = (size - iconSize) / 2;
            ctx.drawImage(img, offset, offset, iconSize, iconSize);
            onReady({
                url: canvasEl.toDataURL(),
                scaledSize: new google.maps.Size(size, size),
                anchor: new google.maps.Point(size / 2, size / 2),
            });
        };
        img.onerror = () => {
            drawFallbackText();
            onReady({
                url: canvasEl.toDataURL(),
                scaledSize: new google.maps.Size(size, size),
                anchor: new google.maps.Point(size / 2, size / 2),
            });
        };
        img.src = '/' + unit.icon_path;
    } else {
        drawFallbackText();
        onReady({
            url: canvasEl.toDataURL(),
            scaledSize: new google.maps.Size(size, size),
            anchor: new google.maps.Point(size / 2, size / 2),
        });
    }

    function drawFallbackText() {
        renderBackground();
        ctx.fillStyle = color;
        ctx.font = 'bold 12px Inter, Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        const abbr = unit.type_name ? unit.type_name.substring(0, 3) : '?';
        ctx.fillText(abbr, size / 2, size / 2);
    }
}

function addUnitToGoogleMap(unit) {
    if (!unit.lat || !unit.lng) {
        unit.lat = mapData.gmap_lat || 0;
        unit.lng = mapData.gmap_lng || 0;
    }

    const color = sideOf(unit).color;
    const latLng = new google.maps.LatLng(parseFloat(unit.lat), parseFloat(unit.lng));
    const hasStart = parseInt(unit.has_start_point, 10) === 1;

    // Default placeholder icon (lingkaran glow cepat)
    const initialIcon = {
        url: `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(`
          <svg xmlns="http://www.w3.org/2000/svg" width="46" height="46" viewBox="0 0 46 46">
            <circle cx="23" cy="23" r="20.5" fill="${color}22" stroke="${color}" stroke-width="1.8"/>
            <text x="23" y="28" text-anchor="middle" font-size="12" font-weight="bold" fill="${color}" font-family="Arial">
              ${escHtml(unit.type_name ? unit.type_name.substring(0, 3) : '?')}
            </text>
          </svg>`)}`,
        scaledSize: new google.maps.Size(46, 46),
        anchor: new google.maps.Point(23, 23),
    };

    const marker = new google.maps.Marker({
        position: latLng,
        map: gmap,
        title: unit.name,
        icon: initialIcon,
        draggable: true,
        label: {
            text: unit.name,
            color: '#EDF2F5',
            fontSize: '14px',
            className: 'gmap-label',
        },
    });

    // Render lingkaran + icon gambar dinamis persis seperti mode canvas
    createGmapMarkerIcon(unit, color, (iconObj) => {
        marker.setIcon(iconObj);
    });

    // Polyline khusus jejak putus-putus militer/taktis
    const lineSymbol = {
        path: 'M 0,-1 0,1',
        strokeOpacity: 1,
        scale: 3,
    };

    const trail = new google.maps.Polyline({
        path: [latLng],
        geodesic: true,
        strokeColor: color,
        strokeOpacity: 0, // 0 agar garis dasarnya transparan dan hanya terlihat garis putus-putus
        icons: [{
            icon: lineSymbol,
            offset: '0',
            repeat: '14px',
        }],
        map: null,
    });

    marker.addListener('click', (e) => {
        showPopup(unit, e);
    });

    // Saat selesai digeser
    marker.addListener('dragend', async (e) => {
        const newLat = e.latLng.lat();
        const newLng = e.latLng.lng();

        const failed = await savePosition(unit.id, {
            lat: newLat,
            lng: newLng
        });
        if (failed) {
            marker.setPosition(new google.maps.LatLng(parseFloat(unit.lat), parseFloat(unit.lng)));
            toastr.error(`${unit.name} dikembalikan: ${failed}`);
            return;
        }
        unit.updated_at = new Date().toISOString();
        const currentStart = parseInt(unit.has_start_point, 10) === 1;

        if (currentStart) {
            const path = trail.getPath();
            if (path.getLength() === 0 && unit.lat && unit.lng) {
                path.push(new google.maps.LatLng(parseFloat(unit.lat), parseFloat(unit.lng)));
            }
            path.push(new google.maps.LatLng(newLat, newLng));
            if (path.getLength() > MAX_TRAIL) path.removeAt(0);
            if (trailVisible && path.getLength() >= 2) trail.setMap(gmap);
        }

        if (socket && socket.connected) {
            socket.emit('unit_moved', {
                unit_id: unit.id,
                name: unit.name,
                type_name: unit.type_name,
                color: color,
                lat: newLat,
                lng: newLng,
                pos_x: null,
                pos_y: null,
                prev_lat: parseFloat(unit.lat),
                prev_lng: parseFloat(unit.lng),
                moved_by: UNAME,
                timestamp: new Date().toISOString(),
                is_final: true,
                has_start_point: currentStart ? 1 : 0,
                map_mode: 'google',
            });
        }

        unit.lat = newLat;
        unit.lng = newLng;
        addHistoryEntry(unit.name, unit.type_name, newLat, newLng, null, 'google');
    });

    gmapMarkers[unit.id] = {
        marker,
        trail,
        unit
    };
}

// ════════════════════════════════════════════════════════════════
// UNIFIED POPUP & ACTION HANDLERS (CUSTOM & GOOGLE MAPS)
// ════════════════════════════════════════════════════════════════
function showPopup(data, e) {
    const unitId = data.unit_id || data.id;
    activePopupId = unitId;

    const popup = document.getElementById('unitPopup');
    if (!popup) return;

    const hasStart = parseInt(data.has_start_point, 10) === 1;

    document.getElementById('popupName').textContent = data.name;
    document.getElementById('popupType').textContent = data.type_name || '—';

    const labelX = document.getElementById('popupLabelX');
    const labelY = document.getElementById('popupLabelY');

    if (currentMode === 'google') {
        if (labelX) labelX.textContent = 'Lat';
        if (labelY) labelY.textContent = 'Lng';
        document.getElementById('popupX').textContent = parseFloat(data.lat || 0).toFixed(6) + '°';
        document.getElementById('popupY').textContent = parseFloat(data.lng || 0).toFixed(6) + '°';
    } else {
        if (labelX) labelX.textContent = 'Pos X';
        if (labelY) labelY.textContent = 'Pos Y';
        document.getElementById('popupX').textContent = (parseFloat(data.pos_x || 0) * 100).toFixed(1) + '%';
        document.getElementById('popupY').textContent = (parseFloat(data.pos_y || 0) * 100).toFixed(1) + '%';
    }

    document.getElementById('popupTime').textContent = data.updated_at ?
        new Date(data.updated_at).toLocaleTimeString('id-ID') :
        '—';

    const descWrap = document.getElementById('popupDescWrap');
    const descEl = document.getElementById('popupDesc');
    if (data.description && data.description.trim() !== '') {
        descEl.textContent = data.description;
        descWrap.style.display = 'block';
    } else {
        descWrap.style.display = 'none';
    }

    const startLabel = document.getElementById('popupStartLabel');
    if (startLabel) {
        startLabel.textContent = hasStart ? '✓ Titik awal sudah di-set' : 'Belum ada titik awal';
        startLabel.style.color = hasStart ? '#6FCB8B' : '#FF8A78';
    }

    // Posisi Popup tepat di samping / atas unit
    const wrapRect = wrap.getBoundingClientRect();
    const popupW = 230;
    const popupH = 240;

    let px = null;
    let py = null;

    if (currentMode === 'google') {
        // Prioritas 1: Gunakan domEvent jika ada
        if (e && e.domEvent && typeof e.domEvent.clientX === 'number') {
            px = e.domEvent.clientX - wrapRect.left + 15;
            py = e.domEvent.clientY - wrapRect.top - 20;
        }
        // Prioritas 2: Konversi LatLng ke container pixel via OverlayView projection
        else if (gmap && (data.lat && data.lng)) {
            initGmapOverlay();
            if (gmapOverlay && gmapOverlay.getProjection()) {
                const latLng = new google.maps.LatLng(parseFloat(data.lat), parseFloat(data.lng));
                const point = gmapOverlay.getProjection().fromLatLngToContainerPixel(latLng);
                if (point) {
                    px = point.x + 15;
                    py = point.y - 20;
                }
            }
        }
        // Fallback jika belum terproyeksi
        if (px === null || py === null) {
            px = (wrapRect.width / 2) - (popupW / 2);
            py = 80;
        }
    } else if (e) {
        px = e.clientX - wrapRect.left + 12;
        py = e.clientY - wrapRect.top - 20;
    }

    if (px !== null && py !== null) {
        // Boundary checking agar popup tidak terpotong tepi layar
        if (px + popupW > wrap.offsetWidth) px = px - popupW - 30;
        if (py + popupH > wrap.offsetHeight) py = py - popupH + 40;
        if (px < 10) px = 10;
        if (py < 10) py = 10;

        popup.style.left = px + 'px';
        popup.style.top = py + 'px';
    }
    popup.style.display = 'block';

    // Bind Buttons
    const btnEdit = document.getElementById('popupBtnEdit');
    const btnDel = document.getElementById('popupBtnDel');
    const btnStart = document.getElementById('popupBtnStart');

    if (CAN_EDIT) {
        if (btnEdit) {
            btnEdit.onclick = () => handleEditUnit(unitId, data.name, data.description, data.side);
        }
        if (btnDel) {
            btnDel.onclick = () => handleDeleteUnit(unitId, data.name);
        }
        if (btnStart) {
            btnStart.onclick = () => handleSetStartPoint(unitId, data.name);
        }
    }
}

function closePopup() {
    const popup = document.getElementById('unitPopup');
    if (popup) popup.style.display = 'none';
    activePopupId = null;
}

// ── Handler Set Titik Awal ──
function handleSetStartPoint(id, name) {
    closePopup();
    Swal.fire({
        title: 'Set Titik Awal?',
        html: `Posisi <strong style="color:#F2B233">${escHtml(name)}</strong> saat ini akan dijadikan titik awal.<br>
           <span style="color:#FF8A78;font-size:14px;">⚠ Histori trail sebelumnya akan direset.</span>`,
        icon: 'question',
        background: '#22313D',
        color: '#EDF2F5',
        showCancelButton: true,
        confirmButtonColor: '#6FCB8B',
        cancelButtonColor: '#A9BBC7',
        confirmButtonText: '<i class="fa fa-flag"></i> Set Titik Awal',
        cancelButtonText: 'Batal',
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                await axios.post('/api/units/set-start/' + id);

                if (currentMode === 'google') {
                    const obj = gmapMarkers[id];
                    if (obj) {
                        const pos = obj.marker.getPosition();
                        obj.trail.setPath([pos]);
                        obj.trail.setMap(null);
                        obj.unit.has_start_point = 1;
                        obj.unit.lat = pos.lat();
                        obj.unit.lng = pos.lng();
                    }
                } else {
                    clearTrail(String(id));
                    const obj = unitObjs[id];
                    if (obj) {
                        obj.data.has_start_point = 1;
                    }
                }

                toastr.success('Titik awal berhasil disimpan!');

                if (socket && socket.connected) {
                    socket.emit('start_point_set', {
                        unit_id: id,
                        name: name
                    });
                }
            } catch (e) {
                console.error('Gagal set titik awal:', e);
                toastr.error(apiError(e, 'Gagal set titik awal.'));
            }
        }
    });
}

// ── Handler Edit Unit ──
function setMarkerName(marker, name) {
    marker.setTitle(name);
    marker.setLabel({
        ...marker.getLabel(),
        text: name
    });
}

function handleEditUnit(id, currentName, currentDesc = '', currentSide = 'kawan') {
    closePopup();
    Swal.fire({
        title: 'Edit Unit',
        background: '#22313D',
        color: '#EDF2F5',
        html: `
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">NAMA UNIT *</label>
        <input id="swalEditName" type="text" value="${escHtml(currentName)}"
               style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;">
      </div>
      <div style="text-align:left;margin-bottom:12px;">
        <label for="swalEditSide" style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">PIHAK</label>
        <select id="swalEditSide" style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;">${sideOptions(currentSide)}</select>
      </div>
      <div style="text-align:left;">
        <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">DESKRIPSI (opsional)</label>
        <textarea id="swalEditDesc"
                  style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;resize:vertical;min-height:80px;font-family:inherit;">${escHtml((currentDesc || '').trim())}</textarea>
      </div>`,
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#F2B233',
        cancelButtonColor: '#A9BBC7',
        preConfirm: () => {
            const name = document.getElementById('swalEditName').value.trim();
            const desc = document.getElementById('swalEditDesc').value.trim();
            if (!name) {
                Swal.showValidationMessage('Nama unit wajib diisi!');
                return false;
            }
            return {
                name,
                side: document.getElementById('swalEditSide').value,
                description: desc
            };
        },
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                await axios.post('/api/units/update/' + id, result.value);

                if (currentMode === 'google') {
                    const obj = gmapMarkers[id];
                    if (obj) {
                        setMarkerName(obj.marker, result.value.name);
                        obj.unit.name = result.value.name;
                        obj.unit.description = result.value.description;
                    }
                    const allUnits = Object.values(gmapMarkers).map((o) => o.unit);
                    updateSidebarList(allUnits);
                } else {
                    const obj = unitObjs[id];
                    if (obj) {
                        obj.data.name = result.value.name;
                        obj.data.description = result.value.description;
                        const items = obj.getObjects();
                        items.forEach((item) => {
                            if (item.type === 'text' && item.top > 0) item.set('text', result.value
                                .name);
                        });
                        obj.setCoords();
                        canvas.renderAll();
                    }
                    const allUnits = Object.values(unitObjs).map((o) => o.data);
                    updateSidebarList(allUnits);
                }

                toastr.success('Unit berhasil diupdate!');
                if (result.value.side !== currentSide) reloadUnits(); // bentuk & warna berubah

                if (socket && socket.connected) {
                    socket.emit('unit_edited', {
                        unit_id: id,
                        name: result.value.name,
                        description: result.value.description,
                        side: result.value.side,
                    });
                }
            } catch (e) {
                toastr.error(apiError(e, 'Gagal update unit.'));
            }
        }
    });
}

// ── Handler Hapus Unit ──
function handleDeleteUnit(id, name) {
    closePopup();
    Swal.fire({
        title: 'Hapus Unit?',
        html: `Unit <strong style="color:#F2B233">${escHtml(name)}</strong> akan dihapus.`,
        icon: 'warning',
        background: '#22313D',
        color: '#EDF2F5',
        showCancelButton: true,
        confirmButtonColor: '#FF8A78',
        cancelButtonColor: '#A9BBC7',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                await axios.post('/api/units/delete/' + id);

                if (currentMode === 'google') {
                    const obj = gmapMarkers[id];
                    if (obj) {
                        obj.marker.setMap(null);
                        if (obj.trail) obj.trail.setMap(null);
                        delete gmapMarkers[id];
                    }
                    const remaining = Object.values(gmapMarkers).map((o) => o.unit);
                    updateSidebarList(remaining);
                    updateStats(remaining);
                    updateFilterChips(remaining);
                } else {
                    const obj = unitObjs[id];
                    if (obj) {
                        clearTrail(id);
                        canvas.remove(obj);
                        delete unitObjs[id];
                        canvas.renderAll();
                    }
                    const remaining = Object.values(unitObjs).map((o) => o.data);
                    updateSidebarList(remaining);
                    updateStats(remaining);
                    updateFilterChips(remaining);
                }

                toastr.success('Unit berhasil dihapus!');

                if (socket && socket.connected) {
                    socket.emit('unit_deleted', {
                        unit_id: id
                    });
                }
            } catch (e) {
                toastr.error(apiError(e, 'Gagal hapus unit.'));
            }
        }
    });
}

// ════════════════════════════════════════════════════════════════
// FUNGSI UI & SIDEBAR BERSAMA
// ════════════════════════════════════════════════════════════════
async function reloadUnits() {
    await loadUnits();
    currentMode === 'google' ? await loadTrailsGoogleMap() : await loadTrailsCustom();
}

async function loadUnits() {
    if (currentMode === 'google') {
        await loadUnitsGoogleMap();
    } else {
        await loadUnitsCustom();
    }
}

async function openAddUnitModal() {
    const res = await axios.get('/api/unit-types');
    const types = res.data.types;

    if (!types.length) {
        Swal.fire({
            title: 'Belum Ada Jenis Unsur',
            text: 'Tambahkan jenis unsur di menu Unit Types terlebih dahulu.',
            icon: 'info',
            background: '#22313D',
            color: '#EDF2F5',
            confirmButtonColor: '#F2B233',
        });
        return;
    }

    const options = types.map((t) => `<option value="${t.id}">${escHtml(t.name)}</option>`).join('');

    const gmapFields = currentMode === 'google' ? `
    <div style="text-align:left;margin-bottom:12px;">
      <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">
        KOORDINAT <span style="color:#A9BBC7;">(kosongkan untuk pakai center peta)</span>
      </label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <input id="swalLat" type="number" step="any" placeholder="Latitude"
               style="background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;">
        <input id="swalLng" type="number" step="any" placeholder="Longitude"
               style="background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;">
      </div>
    </div>` : '';

    Swal.fire({
        title: 'Tambah Unit Baru',
        background: '#22313D',
        color: '#EDF2F5',
        html: `
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">NAMA UNIT *</label>
        <input id="swalUnitName" type="text" placeholder="cth: KRI Diponegoro"
               style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;">
      </div>
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">JENIS UNSUR *</label>
        <select id="swalUnitType"
          style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;">
          ${options}
        </select>
      </div>
      <div style="text-align:left;margin-bottom:12px;">
        <label for="swalUnitSide" style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">PIHAK</label>
        <select id="swalUnitSide" style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;">${sideOptions()}</select>
      </div>
      ${gmapFields}
      <div style="text-align:left;">
        <label style="font-size:14px;color:#A9BBC7;display:block;margin-bottom:6px;">
          DESKRIPSI <span style="color:#A9BBC7;">(opsional)</span>
        </label>
        <textarea id="swalUnitDesc" placeholder="cth: Kapal perang kelas SIGMA..."
                  style="width:100%;background:#18242E;border:1px solid #3D5262;border-radius: 3px;padding:9px 14px;font-size:14px;color:#EDF2F5;outline:none;resize:vertical;min-height:70px;font-family:inherit;"></textarea>
      </div>`,
        showCancelButton: true,
        confirmButtonText: 'Tambah Unit',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#F2B233',
        cancelButtonColor: '#A9BBC7',
        preConfirm: () => {
            const name = document.getElementById('swalUnitName').value.trim();
            const typeId = document.getElementById('swalUnitType').value;
            const desc = document.getElementById('swalUnitDesc').value.trim();
            if (!name) {
                Swal.showValidationMessage('Nama unit wajib diisi!');
                return false;
            }

            const payload = {
                name,
                unit_type_id: typeId,
                side: document.getElementById('swalUnitSide').value,
                description: desc
            };

            if (currentMode === 'google') {
                const lat = document.getElementById('swalLat').value;
                const lng = document.getElementById('swalLng').value;
                if (lat) payload.lat = parseFloat(lat);
                if (lng) payload.lng = parseFloat(lng);
            }
            return payload;
        },
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const res = await axios.post('/api/units/store', result.value);
                const unit = res.data.unit;

                toastr.success('Unit berhasil ditambahkan!');

                if (currentMode === 'google') {
                    await loadUnitsGoogleMap();
                    await loadTrailsGoogleMap();
                } else {
                    await loadUnitsCustom();
                    await loadTrailsCustom();
                }

                if (socket && socket.connected) {
                    socket.emit('unit_added', {
                        name: unit ? unit.name : ''
                    });
                }
            } catch (e) {
                toastr.error(apiError(e, 'Gagal tambah unit.'));
            }
        }
    });
}

function toggleTrail() {
    trailVisible = !trailVisible;

    if (currentMode === 'google') {
        Object.values(gmapMarkers).forEach((obj) => {
            if (obj.trail && parseInt(obj.unit.has_start_point, 10) === 1) {
                obj.trail.setVisible(trailVisible);
            }
        });
    } else if (canvas) {
        Object.values(trailLines).forEach((lines) => {
            lines.forEach((l) => (l.visible = trailVisible));
        });
        canvas.renderAll();
    }

    const btn = document.getElementById('btnTrail');
    if (btn) {
        btn.style.color = trailVisible ? '#F2B233' : '#A9BBC7';
        btn.style.borderColor = trailVisible ? '#F2B23344' : '#3D5262';
    }
}

function addHistoryEntry(name, typeName, xOrLat, yOrLng, movedBy = null, mode = 'custom') {
    const list = document.getElementById('historyList');
    if (!list) return;
    if (!list.querySelector('.history-entry')) list.innerHTML = ''; // buang "No activity yet"

    const now = new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
    const byText = movedBy ? `<span style="color:#F2B23366;font-size:13px;">by ${escHtml(movedBy)}</span>` : '';

    let posText = '';
    if (mode === 'google') {
        posText = `lat:${parseFloat(xOrLat).toFixed(4)} lng:${parseFloat(yOrLng).toFixed(4)}`;
    } else {
        posText = `x:${(xOrLat * 100).toFixed(1)}% y:${(yOrLng * 100).toFixed(1)}%`;
    }

    const entry = document.createElement('div');
    entry.className = 'history-entry';
    entry.innerHTML = `
    <div class="h-dot" style="background:#F2B233;"></div>
    <div class="h-content">
      <div class="h-name">${escHtml(name)}</div>
      <div class="h-pos">${posText}</div>
      ${byText}
    </div>
    <span class="h-time">${now}</span>`;

    list.insertBefore(entry, list.firstChild);
    while (list.children.length > 30) list.removeChild(list.lastChild);
}

function updateStats(units) {
    const totalEl = document.getElementById('statTotal');
    if (totalEl) totalEl.textContent = units.length;

    const counts = {};
    units.forEach((u) => {
        const type = u.type_name || '?';
        counts[type] = (counts[type] || 0) + 1;
    });

    const top = Object.keys(counts).sort((a, b) => counts[b] - counts[a])[0];
    const el = document.getElementById('statDynamic');
    if (el && top) {
        el.innerHTML = `
      <span class="stat-val">${counts[top]}</span>
      <span class="stat-label">${escHtml(top.toUpperCase())}</span>`;
    }
}

function updateSidebarList(units) {
    const list = document.getElementById('sidebarUnitList');
    if (!list) return;

    if (!units.length) {
        list.innerHTML = '<div style="font-size:14px;color:#A9BBC7;padding:8px;">Belum ada unit</div>';
        return;
    }
    list.innerHTML = units.map((u) => `
    <div class="unit-item" onclick="focusUnit(${u.id})">
      <div class="unit-dot" style="background:${sideOf(u).color};"></div>
      <span class="unit-item-name">${escHtml(u.name)}</span>
      <span class="unit-item-badge" style="background:#3A3F3A;color:#F2B233;border:1px solid #F2B23344;">
        ${escHtml(u.type_name || '?')}
      </span>
    </div>`).join('');
}

function updateFilterChips(units) {
    const chips = document.getElementById('filterChips');
    if (!chips) return;

    const types = [...new Set(units.map((u) => u.type_name).filter(Boolean))];
    chips.innerHTML = `<span class="f-chip chip-all" data-type="all" onclick="filterUnits('all',this)">All</span>`;
    types.forEach((t) => {
        chips.innerHTML +=
            `<span class="f-chip chip-custom" data-type="${escHtml(t)}" onclick="filterUnits(this.dataset.type,this)">${escHtml(t)}</span>`;
    });
}

function filterUnits(type, el) {
    document.querySelectorAll('.f-chip').forEach((c) => c.classList.remove('chip-all'));
    if (el) el.classList.add('chip-all');

    if (currentMode === 'google') {
        Object.values(gmapMarkers).forEach((obj) => {
            const match = type === 'all' || obj.unit.type_name === type;
            obj.marker.setVisible(match);
            if (obj.trail && parseInt(obj.unit.has_start_point, 10) === 1) {
                obj.trail.setVisible(match && trailVisible);
            }
        });
    } else if (canvas) {
        Object.values(unitObjs).forEach((obj) => {
            obj.visible = type === 'all' ? true : obj.data.type_name === type;
        });
        canvas.renderAll();
    }
}

function focusUnit(id) {
    if (currentMode === 'google') {
        const obj = gmapMarkers[id];
        if (!obj || !gmap) return;
        gmap.panTo(obj.marker.getPosition());
        gmap.setZoom(16);
    } else {
        const obj = unitObjs[id];
        if (!obj || !canvas) return;
        canvas.setActiveObject(obj);
        const center = canvas.getCenter();
        canvas.setViewportTransform([
            zoomLevel, 0, 0, zoomLevel,
            center.left - obj.left * zoomLevel,
            center.top - obj.top * zoomLevel,
        ]);
    }
}

// ── Search Unit Listener ──
const searchInput = document.getElementById('searchUnit');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        if (currentMode === 'google') {
            Object.values(gmapMarkers).forEach((obj) => {
                const match = obj.unit.name.toLowerCase().includes(q);
                obj.marker.setVisible(match);
                if (obj.trail && parseInt(obj.unit.has_start_point, 10) === 1) {
                    obj.trail.setVisible(match && trailVisible);
                }
            });
        } else if (canvas) {
            Object.values(unitObjs).forEach((obj) => {
                obj.visible = obj.data.name.toLowerCase().includes(q);
            });
            canvas.renderAll();
        }
    });
}

// ── Zoom Controls (Custom Map) ──
function doZoomIn() {
    zoomLevel = Math.min(MAX_ZOOM, parseFloat((zoomLevel + ZOOM_STEP).toFixed(2)));
    applyZoom();
}

function doZoomOut() {
    zoomLevel = Math.max(MIN_ZOOM, parseFloat((zoomLevel - ZOOM_STEP).toFixed(2)));
    applyZoom();
}

function applyZoom() {
    if (!canvas) return;
    const center = canvas.getCenter();
    canvas.zoomToPoint(new fabric.Point(center.left, center.top), zoomLevel);
    updateZoomLabel();
    canvas.requestRenderAll();
}

function updateZoomLabel() {
    const lbl = document.getElementById('zoomLevel');
    if (lbl) lbl.textContent = Math.round(zoomLevel * 100) + '%';
}

const btnZoomIn = document.getElementById('zoomIn');
const btnZoomOut = document.getElementById('zoomOut');
const btnZoomReset = document.getElementById('zoomReset');
const btnTrail = document.getElementById('btnTrail');

if (btnZoomIn) btnZoomIn.addEventListener('click', doZoomIn);
if (btnZoomOut) btnZoomOut.addEventListener('click', doZoomOut);
if (btnZoomReset) btnZoomReset.addEventListener('click', () => {
    zoomLevel = 1;
    if (canvas) {
        canvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
        updateZoomLabel();
        canvas.requestRenderAll();
    }
});
if (btnTrail) btnTrail.addEventListener('click', toggleTrail);

// ════════════════════════════════════════════════════════════════
// SOCKET.IO EVENT HANDLERS (MULTI-MODE)
// ════════════════════════════════════════════════════════════════
function setupSocketListeners() {
    socket.on('unit_moved', (data) => {
        // 1. Google Maps Mode
        if (data.map_mode === 'google' && currentMode === 'google') {
            const obj = gmapMarkers[data.unit_id];
            if (!obj) return;

            const newLatLng = new google.maps.LatLng(parseFloat(data.lat), parseFloat(data.lng));
            obj.marker.setPosition(newLatLng);

            if (data.is_final && parseInt(data.has_start_point, 10) === 1) {
                const path = obj.trail.getPath();
                path.push(newLatLng);
                if (path.getLength() > MAX_TRAIL) path.removeAt(0);
                if (trailVisible && !obj.trail.getMap()) obj.trail.setMap(gmap);
            }

            obj.unit.lat = data.lat;
            obj.unit.lng = data.lng;

            if (data.is_final) {
                addHistoryEntry(data.name, data.type_name, data.lat, data.lng, data.moved_by, 'google');
            }

            // 2. Custom Map Mode
        } else if ((!data.map_mode || data.map_mode === 'custom') && currentMode === 'custom') {
            const obj = unitObjs[data.unit_id];
            if (!obj || !canvas) return;

            const pos = percentToCanvas(parseFloat(data.pos_x), parseFloat(data.pos_y));

            obj.animate({
                left: pos.x,
                top: pos.y
            }, {
                duration: 60,
                onChange: () => canvas.requestRenderAll(),
                easing: fabric.util.ease.easeOutQuad,
                onComplete: () => obj.setCoords(),
            });

            if (data.is_final === true) {
                obj.data.pos_x = data.pos_x;
                obj.data.pos_y = data.pos_y;
                obj.data.updated_at = data.timestamp;

                const hasStart = parseInt(data.has_start_point, 10) === 1;
                if (hasStart && data.prev_x !== null && data.prev_x !== undefined) {
                    const prevX = parseFloat(data.prev_x);
                    const prevY = parseFloat(data.prev_y);
                    const newX = parseFloat(data.pos_x);
                    const newY = parseFloat(data.pos_y);
                    const dist = Math.abs(newX - prevX) + Math.abs(newY - prevY);

                    if (dist > 0.001) {
                        const trailColor = data.color || obj.data.color || '#F2B233';
                        addTrailPoint(data.unit_id, prevX, prevY, newX, newY, trailColor);
                    }
                }

                addHistoryEntry(data.name, data.type_name, data.pos_x, data.pos_y, data.moved_by, 'custom');
            }
        }
    });

    socket.on('unit_deleted', (data) => {
        if (currentMode === 'google') {
            const obj = gmapMarkers[data.unit_id];
            if (!obj) return;
            obj.marker.setMap(null);
            if (obj.trail) obj.trail.setMap(null);
            delete gmapMarkers[data.unit_id];

            const remaining = Object.values(gmapMarkers).map((o) => o.unit);
            updateSidebarList(remaining);
            updateStats(remaining);
            updateFilterChips(remaining);
        } else {
            const obj = unitObjs[data.unit_id];
            if (!obj) return;
            clearTrail(String(data.unit_id));
            canvas.remove(obj);
            delete unitObjs[data.unit_id];
            canvas.renderAll();

            const remaining = Object.values(unitObjs).map((o) => o.data);
            updateSidebarList(remaining);
            updateStats(remaining);
            updateFilterChips(remaining);
        }
        toastr.warning('Sebuah unit telah dihapus.', '', {
            timeOut: 2500
        });
    });

    socket.on('unit_edited', (data) => {
        if (currentMode === 'google') {
            const obj = gmapMarkers[data.unit_id];
            if (!obj) return;
            setMarkerName(obj.marker, data.name);
            obj.unit.name = data.name;
            obj.unit.description = data.description;

            const allUnits = Object.values(gmapMarkers).map((o) => o.unit);
            updateSidebarList(allUnits);
        } else {
            const obj = unitObjs[data.unit_id];
            if (!obj) return;
            obj.data.name = data.name;
            if (data.description !== undefined) {
                obj.data.description = data.description;
            }

            const items = obj.getObjects();
            items.forEach((item) => {
                if (item.type === 'text' && item.top > 0) item.set('text', data.name);
            });
            obj.setCoords();
            canvas.renderAll();

            const allUnits = Object.values(unitObjs).map((o) => o.data);
            updateSidebarList(allUnits);
        }
        if (data.side) reloadUnits();
        toastr.info(`Unit diupdate: ${data.name}`, '', {
            timeOut: 2500
        });
    });

    socket.on('unit_added', (data) => {
        loadUnits().then(() => {
            if (currentMode === 'custom') loadTrailsCustom();
            else if (currentMode === 'google') loadTrailsGoogleMap();
        });
        toastr.success(`Unit baru ditambahkan: ${data.name}`);
    });

    socket.on('start_point_set', (data) => {
        if (currentMode === 'custom') {
            clearTrail(String(data.unit_id));
            const obj = unitObjs[data.unit_id];
            if (obj) obj.data.has_start_point = 1;
        } else {
            const obj = gmapMarkers[data.unit_id];
            if (obj) {
                const pos = obj.marker.getPosition();
                obj.trail.setPath([pos]);
                obj.trail.setMap(null);
                obj.unit.has_start_point = 1;
            }
        }
        toastr.info(`Titik awal ${data.name} telah di-set`, '', {
            timeOut: 2500
        });
    });

    socket.on('history_reset_all', () => {
        if (currentMode === 'custom') {
            clearAllTrails();
            if (canvas) canvas.renderAll();
            Object.values(unitObjs).forEach((obj) => {
                obj.data.has_start_point = 0;
            });
        } else {
            Object.values(gmapMarkers).forEach((obj) => {
                obj.trail.setPath([obj.marker.getPosition()]);
                obj.trail.setMap(null);
                obj.unit.has_start_point = 0;
            });
        }
        toastr.warning('History semua unit telah direset!', '', {
            timeOut: 3000
        });
    });

    socket.on('history_reset_unit', (data) => {
        if (currentMode === 'custom') {
            clearTrail(String(data.unit_id));
            const obj = unitObjs[data.unit_id];
            if (obj) obj.data.has_start_point = 0;
        } else {
            const obj = gmapMarkers[data.unit_id];
            if (obj) {
                obj.trail.setPath([obj.marker.getPosition()]);
                obj.trail.setMap(null);
                obj.unit.has_start_point = 0;
            }
        }
        toastr.warning('History sebuah unit telah direset!', '', {
            timeOut: 3000
        });
    });

    socket.on('map_changed', () => {
        toastr.warning('Peta operasi telah diganti! Memuat peta baru...', '', {
            timeOut: 3000
        });
        setTimeout(() => window.location.reload(), 3000);
    });

    // ── Paparan dimulai: layar ini ikut menampilkannya ──
    let paparanFresh = false; // true = baru dimulai saat halaman ini terbuka
    socket.on('paparan_fase', (data) => {
        const url = `/scenarios/paparan/${parseInt(data.scenario_id, 10)}?ikuti=1`;
        // Pengelola yang sengaja membuka Live Map tidak ditarik ke paparan yang sudah berjalan
        if (CAN_EDIT && !paparanFresh) {
            paparanFresh = true;
            toastr.info(`Paparan "${data.name}" sedang berjalan. Klik untuk mengikuti.`, '', {
                timeOut: 10000,
                onclick: () => window.location = url
            });
            return;
        }
        window.location = url;
    });
    socket.on('paparan_kosong', () => paparanFresh = true);
    socket.on('paparan_tutup', () => paparanFresh = true);

    socket.on('connect', () => socket.emit('paparan_sync'));
    if (socket.connected) socket.emit('paparan_sync');
}

// ════════════════════════════════════════════════════════════════
// BOOTSTRAP & EVENT LISTENERS
// ════════════════════════════════════════════════════════════════
// Ikuti ukuran area peta: jendela berubah, sidebar/panel dibuka-tutup, rotasi HP
let resizeTimer = null;
let lastSize = '';
new ResizeObserver(() => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        const size = wrap.offsetWidth + 'x' + wrap.offsetHeight;
        if (size === lastSize || !mapData || currentMode !== 'custom' || !canvas || !bgImage) return;
        lastSize = size;

        canvas.setWidth(wrap.offsetWidth);
        canvas.setHeight(wrap.offsetHeight);
        closePopup();
        loadBgImage(mapData.image_path, async () => {
            await loadUnitsCustom();
            await loadTrailsCustom();
        });
    }, 200);
}).observe(wrap);

loadMap().then(async () => {
    lastSize = wrap.offsetWidth + 'x' + wrap.offsetHeight;
    setupSocketListeners();

    // Dibuka dari tombol di halaman lain: ?add=1
    const params = new URLSearchParams(window.location.search);
    if (![...params.keys()].length) return;
    history.replaceState(null, '', '/dashboard');
    if (!CAN_EDIT || !mapData) return;

    if (params.get('add')) openAddUnitModal();
});
</script>
<?= $this->endSection() ?>