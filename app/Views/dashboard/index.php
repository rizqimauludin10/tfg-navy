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
    background: #0d1525ee;
    border: 0.5px solid #00cfff44;
    border-radius: 8px;
    padding: 12px 14px;
    width: 180px;
    box-sizing: border-box;
    backdrop-filter: blur(6px);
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
    font-size: 12px;
    font-weight: 500;
    color: #00cfff;
}

.popup-close {
    color: #3a5070;
    cursor: pointer;
    font-size: 16px;
    line-height: 1;
}

.popup-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 3px;
}

.popup-key {
    font-size: 10px;
    color: #3a5070;
}

.popup-val {
    font-size: 10px;
    color: #7090b0;
}

.popup-divider {
    height: 0.5px;
    background: #1e2d4a;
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
    font-size: 10px;
    padding: 6px 0;
    border-radius: 4px;
    cursor: pointer;
    text-align: center;
    border: 0.5px solid;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    box-sizing: border-box;
    width: 100%;
}

.popup-btn-edit {
    background: #00cfff15;
    color: #00cfff;
    border-color: #00cfff44;
}

.popup-btn-edit:hover {
    background: #00cfff25;
}

.popup-btn-del {
    background: #ff445515;
    color: #ff4455;
    border-color: #ff445544;
}

.popup-btn-del:hover {
    background: #ff445525;
}

.popup-btn-start {
    background: #22c55e15;
    color: #22c55e;
    border-color: #22c55e44;
}

.popup-btn-start:hover {
    background: #22c55e25;
}

.gmap-label {
    background: rgba(10, 14, 26, 0.85);
    border: 0.5px solid rgba(0, 207, 255, 0.3);
    border-radius: 4px;
    padding: 2px 6px;
    margin-top: 42px;
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    pointer-events: none;
    white-space: nowrap;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="canvas-wrap" id="canvasWrap">

    <!-- Fullscreen & Map Name Badge -->
    <div class="fs-badge" id="fsBadge">FULLSCREEN MAP MODE</div>
    <div class="map-badge" id="mapBadge" style="display:none; color:#00cfff;"></div>

    <!-- No map placeholder -->
    <div class="no-map" id="noMap" style="display:none;">
        <i class="fa fa-map"></i>
        <p>BELUM ADA PETA</p>
        <?php if (session()->get('role') === 'superadmin'): ?>
        <a href="/map-settings" style="font-size:11px;color:#00cfff;border:0.5px solid #00cfff44;
                padding:5px 14px;border-radius:5px;text-decoration:none;margin-top:4px;">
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
            <span class="popup-key">Pos X</span>
            <span class="popup-val" id="popupX">—</span>
        </div>
        <div class="popup-row">
            <span class="popup-key">Pos Y</span>
            <span class="popup-val" id="popupY">—</span>
        </div>

        <div class="popup-divider"></div>

        <!-- Deskripsi Unit -->
        <div id="popupDescWrap" style="margin-bottom:8px;display:none;">
            <div style="font-size:10px;color:#3a5070;margin-bottom:4px;">DESKRIPSI</div>
            <div id="popupDesc" style="font-size:11px;color:#7090b0;line-height:1.5;
                background:#0a1220;border:0.5px solid #1e2d4a;
                border-radius:5px;padding:7px 9px;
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
            <span style="font-size:10px;" id="popupStartLabel">—</span>
        </div>

        <!-- Tombol Aksi (Khusus Admin & Superadmin) -->
        <?php if (in_array(session()->get('role'), ['admin','superadmin'])): ?>
        <div class="popup-actions">
            <div class="popup-btn popup-btn-edit" id="popupBtnEdit">
                <i class="fa fa-pen" style="font-size:9px;"></i> Edit
            </div>
            <div class="popup-btn popup-btn-del" id="popupBtnDel">
                <i class="fa fa-trash" style="font-size:9px;"></i> Hapus
            </div>
        </div>
        <div style="margin-top:6px;">
            <div class="popup-btn popup-btn-start" id="popupBtnStart">
                <i class="fa fa-flag" style="font-size:9px;"></i> Set Titik Awal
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
            <i class="fa fa-expand" style="font-size:10px;"></i>
        </div>
    </div>

    <!-- Toggle Trail Button -->
    <div style="position:absolute;bottom:16px;left:56px;z-index:10;">
        <div id="btnTrail" onclick="toggleTrail()" style="background:#0d1525cc;border:0.5px solid #00cfff44;border-radius:5px;
            padding:5px 10px;font-size:10px;color:#00cfff;cursor:pointer;
            display:flex;align-items:center;gap:5px;white-space:nowrap;">
            <i class="fa fa-route" style="font-size:10px;"></i> Trail
        </div>
    </div>

    <!-- Pan Hint (Khusus Custom Map) -->
    <div id="panHint" style="position:absolute;top:10px;right:16px;z-index:10;
            background:#0d1525cc;border:0.5px solid #1e2d4a;
            border-radius:6px;padding:4px 10px;font-size:10px;
            color:#00cfff;display:flex;align-items:center;gap:5px;">
        <i class="fa fa-hand" style="font-size:10px;"></i>
        Alt + Drag untuk geser peta
    </div>

    <!-- Quick Link Pengaturan Peta (Khusus Superadmin) -->
    <?php if (session()->get('role') === 'superadmin'): ?>
    <div class="upload-hint" onclick="window.location='/map-settings'">
        <i class="fa fa-cog" style="font-size:10px;"></i> Pengaturan Peta
    </div>
    <?php endif; ?>

    <!-- Playback Bar -->
    <div id="playbackBar" style="display:none;position:absolute;bottom:0;left:0;right:0;
            background:#0d1220ee;border-top:0.5px solid #1e2d4a;
            padding:10px 16px;z-index:20;backdrop-filter:blur(6px);">

        <!-- Top row — scenario info + controls -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">

            <!-- Scenario name -->
            <div style="flex:1;min-width:0;">
                <div style="font-size:11px;color:#2a4060;letter-spacing:1px;">SCENARIO</div>
                <div style="font-size:13px;color:#c0d8f0;font-weight:500;" id="pbScenarioName">—</div>
            </div>

            <!-- Jam skenario -->
            <div style="text-align:center;">
                <div style="font-size:10px;color:#2a4060;letter-spacing:1px;">JAM SIMULASI</div>
                <div style="font-size:20px;color:#00cfff;font-family:monospace;font-weight:600;" id="pbClock">08:00:00
                </div>
            </div>

            <!-- Controls -->
            <div style="display:flex;align-items:center;gap:8px;">
                <!-- Speed -->
                <select id="pbSpeed" style="background:#0a1220;border:0.5px solid #1e2d4a;
                     border-radius:5px;padding:5px 8px;font-size:11px;
                     color:#7090b0;outline:none;cursor:pointer;">
                    <option value="1">1x</option>
                    <option value="2">2x</option>
                    <option value="5">5x</option>
                    <option value="10">10x</option>
                </select>

                <!-- Play -->
                <button id="pbBtnPlay" onclick="playbackPlay()" style="width:34px;height:34px;border-radius:50%;
                     background:#22c55e18;border:0.5px solid #22c55e55;
                     color:#22c55e;cursor:pointer;font-size:14px;
                     display:flex;align-items:center;justify-content:center;">
                    <i class="fa fa-play"></i>
                </button>

                <!-- Pause -->
                <button id="pbBtnPause" onclick="playbackPause()" style="width:34px;height:34px;border-radius:50%;
                     background:#f59e0b18;border:0.5px solid #f59e0b55;
                     color:#f59e0b;cursor:pointer;font-size:14px;
                     display:flex;align-items:center;justify-content:center;
                     display:none;">
                    <i class="fa fa-pause"></i>
                </button>

                <!-- Stop -->
                <button onclick="playbackStop()" style="width:34px;height:34px;border-radius:50%;
                     background:#ff445518;border:0.5px solid #ff445544;
                     color:#ff4455;cursor:pointer;font-size:14px;
                     display:flex;align-items:center;justify-content:center;">
                    <i class="fa fa-stop"></i>
                </button>

                <!-- Close -->
                <button onclick="closePlayback()" style="width:34px;height:34px;border-radius:6px;
                     background:#0e1a2a;border:0.5px solid #1e2d4a;
                     color:#3a5070;cursor:pointer;font-size:12px;
                     display:flex;align-items:center;justify-content:center;">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Progress bar -->
        <div style="position:relative;height:3px;background:#1e2d4a;border-radius:2px;">
            <div id="pbProgress" style="height:100%;background:#00cfff;border-radius:2px;
                width:0%;transition:width 0.5s linear;"></div>
        </div>

        <!-- Waypoint labels -->
        <div id="pbWaypointLabels" style="display:flex;justify-content:space-between;
              margin-top:4px;font-size:9px;color:#2a4060;">
        </div>

    </div>

</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// ════════════════════════════════════════════════════════════════
// KONFIGURASI & VARIABEL GLOBAL
// ════════════════════════════════════════════════════════════════
const ROLE = '<?= session()->get('role') ?>';
const USER_ID = <?= session()->get('user_id') ?>;
const UNAME = '<?= session()->get('name') ?>';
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
let dragStartX = null;
let dragStartY = null;
let trailVisible = true;

// Google Maps
let gmap = null;
let gmapMarkers = {};
let gmapOverlay = null;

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
    await new Promise((resolve) => setTimeout(resolve, 300));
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
    });

    let isPanning = false;
    let lastPanX = 0;
    let lastPanY = 0;

    canvas.on('mouse:down', (opt) => {
        const e = opt.e;
        if (e.altKey || e.button === 1) {
            isPanning = true;
            lastPanX = e.clientX;
            lastPanY = e.clientY;
            canvas.defaultCursor = 'grabbing';
            canvas.setCursor('grabbing');
            e.preventDefault();
            return;
        }
        if (!opt.target) closePopup();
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
        opt.e.deltaY > 0 ? doZoomOut() : doZoomIn();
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
        if (canvas) {
            Object.values(unitObjs).forEach((o) => canvas.remove(o));
        }
        unitObjs = {};
        units.forEach((u) => addUnitToCanvas(u));
        updateStats(units);
        updateSidebarList(units);
        updateFilterChips(units);
        if (canvas) canvas.renderAll();
    } catch (e) {
        console.error('Gagal load units custom:', e);
    }
}

function addUnitToCanvas(unit) {
    const pos = percentToCanvas(parseFloat(unit.pos_x), parseFloat(unit.pos_y));
    const size = 52;
    const color = unit.color || '#00cfff';

    fabric.Image.fromURL(
        unit.icon_path ? '/' + unit.icon_path : '',
        (img) => {
            const circle = new fabric.Circle({
                radius: size / 2,
                fill: color + '18',
                stroke: color,
                strokeWidth: 1.5,
                originX: 'center',
                originY: 'center',
            });

            const label = new fabric.Text(unit.name, {
                fontSize: 12,
                fill: color,
                originX: 'center',
                originY: 'top',
                top: size / 2 + 5,
                fontFamily: 'Inter, sans-serif',
                backgroundColor: 'rgba(10,14,26,0.7)',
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
                        fontSize: 11,
                        fill: '#00cfff',
                        fontWeight: 'bold',
                        originX: 'center',
                        originY: 'center',
                        fontFamily: 'Inter, sans-serif',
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
                    unit_id: unit.id,
                    name: unit.name,
                    description: unit.description || '',
                    type_name: unit.type_name,
                    color: color,
                    pos_x: unit.pos_x,
                    pos_y: unit.pos_y,
                    updated_at: unit.updated_at,
                    has_start_point: parseInt(unit.has_start_point, 10) || 0,
                },
            });

            group.on('mousedown', (opt) => {
                dragStartX = group.left;
                dragStartY = group.top;
                if (opt.e.detail === 2) {
                    opt.e.stopPropagation();
                    showPopup(group.data, opt.e);
                }
            });

            // Realtime moving
            group.on('moving', () => {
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

            // Drag selesai (final)
            group.on('modified', () => {
                const {
                    px: newPx,
                    py: newPy
                } = canvasToPercent(group.left, group.top);

                let prevPx = parseFloat(group.data.pos_x);
                let prevPy = parseFloat(group.data.pos_y);

                if (dragStartX !== null && dragStartY !== null) {
                    const converted = canvasToPercent(dragStartX, dragStartY);
                    prevPx = converted.px;
                    prevPy = converted.py;
                }

                const dist = Math.abs(newPx - prevPx) + Math.abs(newPy - prevPy);
                const hasStart = parseInt(group.data.has_start_point, 10) === 1;

                if (dist > 0.001 && hasStart) {
                    addTrailPoint(unit.id, prevPx, prevPy, newPx, newPy, color);
                }

                group.data.pos_x = newPx;
                group.data.pos_y = newPy;
                group.data.updated_at = new Date().toISOString();
                dragStartX = null;
                dragStartY = null;

                savePosition(unit.id, newPx, newPy);
                addHistoryEntry(unit.name, unit.type_name, newPx, newPy, null, 'custom');

                if (socket && socket.connected) {
                    socket.emit('unit_moved', {
                        unit_id: unit.id,
                        name: unit.name,
                        type_name: unit.type_name,
                        color: color,
                        pos_x: newPx,
                        pos_y: newPy,
                        prev_x: prevPx,
                        prev_y: prevPy,
                        moved_by: UNAME,
                        timestamp: new Date().toISOString(),
                        is_final: true,
                        has_start_point: hasStart ? 1 : 0,
                        map_mode: 'custom',
                    });
                }
            });

            canvas.add(group);
            unitObjs[unit.id] = group;
            canvas.renderAll();
        }, {
            crossOrigin: 'anonymous'
        }
    );
}

async function savePosition(unitId, px, py) {
    try {
        await axios.post('/api/units/update-pos/' + unitId, {
            pos_x: px,
            pos_y: py
        });
    } catch (e) {
        console.error('Gagal simpan posisi custom:', e);
    }
}

// ── Trail Logic (Custom Map) ──
async function loadTrailsCustom() {
    try {
        const res = await axios.get('/api/history?limit=200');
        const history = res.data.history || [];

        const grouped = {};
        history.forEach((h) => {
            if (!grouped[h.unit_id]) grouped[h.unit_id] = [];
            grouped[h.unit_id].push(h);
        });

        clearAllTrails();

        Object.keys(grouped).forEach((unitId) => {
            const points = grouped[unitId].slice(0, MAX_TRAIL).reverse();
            const color = grouped[unitId][0].color || '#00cfff';
            const unitObj = unitObjs[unitId];

            if (unitObj && parseInt(unitObj.data.has_start_point, 10) === 1) {
                drawTrail(unitId, points, color);
            }
        });

        if (canvas) canvas.renderAll();
    } catch (e) {
        console.error('Gagal load trail custom:', e);
    }
}

function drawTrail(unitId, points, color = '#00cfff') {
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
            strokeWidth: 1.5,
            strokeDashArray: [10, 5],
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

function addTrailPoint(unitId, fromX, fromY, toX, toY, color = '#00cfff') {
    const key = String(unitId);
    if (!trailLines[key]) trailLines[key] = [];

    const from = percentToCanvas(fromX, fromY);
    const to = percentToCanvas(toX, toY);

    const line = new fabric.Line([from.x, from.y, to.x, to.y], {
        stroke: color,
        strokeWidth: 1.5,
        strokeDashArray: [10, 5],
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
        styles: gmapDarkStyle(),
    });

    initGmapOverlay();

    await loadUnitsGoogleMap();
    await new Promise((resolve) => setTimeout(resolve, 300));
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
    return new Promise((resolve) => {
        if (window.google && window.google.maps) {
            resolve();
            return;
        }
        window.initGoogleMapsCallback = resolve;
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&callback=initGoogleMapsCallback`;
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    });
}

function gmapDarkStyle() {
    return [{
            elementType: 'geometry',
            stylers: [{
                color: '#0a0e1a'
            }]
        },
        {
            elementType: 'labels.text.fill',
            stylers: [{
                color: '#3a5070'
            }]
        },
        {
            elementType: 'labels.text.stroke',
            stylers: [{
                color: '#0a0e1a'
            }]
        },
        {
            featureType: 'road',
            elementType: 'geometry',
            stylers: [{
                color: '#0d1220'
            }]
        },
        {
            featureType: 'road',
            elementType: 'geometry.stroke',
            stylers: [{
                color: '#1e2d4a'
            }]
        },
        {
            featureType: 'road',
            elementType: 'labels.text.fill',
            stylers: [{
                color: '#3a5070'
            }]
        },
        {
            featureType: 'water',
            elementType: 'geometry',
            stylers: [{
                color: '#060c18'
            }]
        },
        {
            featureType: 'water',
            elementType: 'labels.text.fill',
            stylers: [{
                color: '#1a3050'
            }]
        },
        {
            featureType: 'transit',
            stylers: [{
                visibility: 'off'
            }]
        },
        {
            featureType: 'administrative',
            elementType: 'geometry.stroke',
            stylers: [{
                color: '#1e2d4a'
            }]
        },
        {
            featureType: 'landscape',
            elementType: 'geometry',
            stylers: [{
                color: '#0a0e1a'
            }]
        },
    ];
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
        const res = await axios.get('/api/history?limit=300');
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
        ctx.clearRect(0, 0, size, size);
        ctx.beginPath();
        ctx.arc(size / 2, size / 2, (size / 2) - 2.5, 0, Math.PI * 2);
        ctx.fillStyle = color + '22';
        ctx.fill();
        ctx.lineWidth = 1.8;
        ctx.strokeStyle = color;
        ctx.stroke();
    }

    renderBackground();

    if (unit.icon_path) {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            renderBackground();
            const iconSize = size * 0.60;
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

    const color = unit.color || '#00cfff';
    const latLng = new google.maps.LatLng(parseFloat(unit.lat), parseFloat(unit.lng));
    const hasStart = parseInt(unit.has_start_point, 10) === 1;

    // Default placeholder icon (lingkaran glow cepat)
    const initialIcon = {
        url: `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(`
          <svg xmlns="http://www.w3.org/2000/svg" width="46" height="46" viewBox="0 0 46 46">
            <circle cx="23" cy="23" r="20.5" fill="${color}22" stroke="${color}" stroke-width="1.8"/>
            <text x="23" y="28" text-anchor="middle" font-size="12" font-weight="bold" fill="${color}" font-family="Arial">
              ${unit.type_name ? unit.type_name.substring(0, 3) : '?'}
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
            color: color,
            fontSize: '11px',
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

    marker.addListener('dblclick', (e) => {
        showPopup(unit, e);
    });

    // Saat selesai digeser
    marker.addListener('dragend', (e) => {
        const newLat = e.latLng.lat();
        const newLng = e.latLng.lng();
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

        savePositionGmap(unit.id, newLat, newLng);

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

async function savePositionGmap(unitId, lat, lng) {
    try {
        await axios.post('/api/units/update-pos/' + unitId, {
            lat,
            lng
        });
    } catch (e) {
        console.error('Gagal simpan posisi gmap:', e);
    }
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

    const labelX = document.querySelector('#unitPopup .popup-key:nth-child(3)');
    const labelY = document.querySelector('#unitPopup .popup-key:nth-child(5)');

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
        startLabel.style.color = hasStart ? '#22c55e' : '#ff4455';
    }

    // Posisi Popup tepat di samping / atas unit
    const wrapRect = wrap.getBoundingClientRect();
    const popupW = 180;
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
            btnEdit.onclick = () => handleEditUnit(unitId, data.name, data.description);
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
        html: `Posisi <strong style="color:#00cfff">${name}</strong> saat ini akan dijadikan titik awal.<br>
           <span style="color:#ff6070;font-size:11px;">⚠ Histori trail sebelumnya akan direset.</span>`,
        icon: 'question',
        background: '#0d1220',
        color: '#c0d8f0',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#1e2d4a',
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
                toastr.error('Gagal set titik awal.');
            }
        }
    });
}

// ── Handler Edit Unit ──
function handleEditUnit(id, currentName, currentDesc = '') {
    closePopup();
    Swal.fire({
        title: 'Edit Unit',
        background: '#0d1220',
        color: '#c0d8f0',
        html: `
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">NAMA UNIT *</label>
        <input id="swalEditName" type="text" value="${currentName}"
               style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;">
      </div>
      <div style="text-align:left;">
        <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">DESKRIPSI (opsional)</label>
        <textarea id="swalEditDesc"
                  style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;resize:vertical;min-height:80px;font-family:inherit;">${(currentDesc || '').trim()}</textarea>
      </div>`,
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#00cfff',
        cancelButtonColor: '#1e2d4a',
        preConfirm: () => {
            const name = document.getElementById('swalEditName').value.trim();
            const desc = document.getElementById('swalEditDesc').value.trim();
            if (!name) {
                Swal.showValidationMessage('Nama unit wajib diisi!');
                return false;
            }
            return {
                name,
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
                        obj.marker.setTitle(result.value.name);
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

                if (socket && socket.connected) {
                    socket.emit('unit_edited', {
                        unit_id: id,
                        name: result.value.name,
                        description: result.value.description,
                    });
                }
            } catch (e) {
                toastr.error('Gagal update unit.');
            }
        }
    });
}

// ── Handler Hapus Unit ──
function handleDeleteUnit(id, name) {
    closePopup();
    Swal.fire({
        title: 'Hapus Unit?',
        html: `Unit <strong style="color:#00cfff">${name}</strong> akan dihapus.`,
        icon: 'warning',
        background: '#0d1220',
        color: '#c0d8f0',
        showCancelButton: true,
        confirmButtonColor: '#ff4455',
        cancelButtonColor: '#1e2d4a',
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
                toastr.error('Gagal hapus unit.');
            }
        }
    });
}

// ════════════════════════════════════════════════════════════════
// FUNGSI UI & SIDEBAR BERSAMA
// ════════════════════════════════════════════════════════════════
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
            background: '#0d1220',
            color: '#c0d8f0',
            confirmButtonColor: '#00cfff',
        });
        return;
    }

    const options = types.map((t) => `<option value="${t.id}">${t.name}</option>`).join('');

    const gmapFields = currentMode === 'google' ? `
    <div style="text-align:left;margin-bottom:12px;">
      <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">
        KOORDINAT <span style="color:#1e2d4a;">(kosongkan untuk pakai center peta)</span>
      </label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <input id="swalLat" type="number" step="any" placeholder="Latitude"
               style="background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;">
        <input id="swalLng" type="number" step="any" placeholder="Longitude"
               style="background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;">
      </div>
    </div>` : '';

    Swal.fire({
        title: 'Tambah Unit Baru',
        background: '#0d1220',
        color: '#c0d8f0',
        html: `
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">NAMA UNIT *</label>
        <input id="swalUnitName" type="text" placeholder="cth: KRI Diponegoro"
               style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;">
      </div>
      <div style="text-align:left;margin-bottom:12px;">
        <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">JENIS UNSUR *</label>
        <select id="swalUnitType"
          style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;">
          ${options}
        </select>
      </div>
      ${gmapFields}
      <div style="text-align:left;">
        <label style="font-size:11px;color:#3a5070;letter-spacing:1px;display:block;margin-bottom:6px;">
          DESKRIPSI <span style="color:#1e2d4a;">(opsional)</span>
        </label>
        <textarea id="swalUnitDesc" placeholder="cth: Kapal perang kelas SIGMA..."
                  style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;border-radius:6px;padding:9px 14px;font-size:12px;color:#c0d8f0;outline:none;resize:vertical;min-height:70px;font-family:inherit;"></textarea>
      </div>`,
        showCancelButton: true,
        confirmButtonText: 'Tambah Unit',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#00cfff',
        cancelButtonColor: '#1e2d4a',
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
                toastr.error('Gagal tambah unit.');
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
        btn.style.color = trailVisible ? '#00cfff' : '#3a5070';
        btn.style.borderColor = trailVisible ? '#00cfff44' : '#1e2d4a';
    }
}

function addHistoryEntry(name, typeName, xOrLat, yOrLng, movedBy = null, mode = 'custom') {
    const list = document.getElementById('historyList');
    if (!list) return;

    const now = new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
    const byText = movedBy ? `<span style="color:#00cfff66;font-size:9px;">by ${movedBy}</span>` : '';

    let posText = '';
    if (mode === 'google') {
        posText = `lat:${parseFloat(xOrLat).toFixed(4)} lng:${parseFloat(yOrLng).toFixed(4)}`;
    } else {
        posText = `x:${(xOrLat * 100).toFixed(1)}% y:${(yOrLng * 100).toFixed(1)}%`;
    }

    const entry = document.createElement('div');
    entry.className = 'history-entry';
    entry.innerHTML = `
    <div class="h-dot" style="background:#00cfff;"></div>
    <div class="h-content">
      <div class="h-name">${name}</div>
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
        counts[u.type_name] = (counts[u.type_name] || 0) + 1;
    });

    const top = Object.keys(counts).sort((a, b) => counts[b] - counts[a])[0];
    const el = document.getElementById('statDynamic');
    if (el && top) {
        el.innerHTML = `
      <span class="stat-val">${counts[top]}</span>
      <span class="stat-label">${top.toUpperCase()}</span>`;
    }
}

function updateSidebarList(units) {
    const list = document.getElementById('sidebarUnitList');
    if (!list) return;

    if (!units.length) {
        list.innerHTML = '<div style="font-size:11px;color:#1e2d4a;padding:8px;">Belum ada unit</div>';
        return;
    }
    list.innerHTML = units.map((u) => `
    <div class="unit-item" onclick="focusUnit(${u.id})">
      <div class="unit-dot" style="background:#00cfff;"></div>
      <span class="unit-item-name">${u.name}</span>
      <span class="unit-item-badge" style="background:#0e2040;color:#00cfff;border:0.5px solid #00cfff44;">
        ${u.type_name || '?'}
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
            `<span class="f-chip chip-custom" data-type="${t}" onclick="filterUnits('${t}',this)">${t}</span>`;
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
        canvas.viewportTransform[4] = center.left - obj.left * zoomLevel;
        canvas.viewportTransform[5] = center.top - obj.top * zoomLevel;
        canvas.renderAll();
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
                duration: 100,
                onChange: canvas.renderAll.bind(canvas),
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
                        const trailColor = data.color || obj.data.color || '#00cfff';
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
            obj.marker.setTitle(data.name);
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

    // ── Playback sync ──
    socket.on('playback_load', async (data) => {
        toastr.info(
            `Scenario "${data.name}" sedang diload...`,
            '', {
                timeOut: 2000
            }
        );
        await loadScenarioForPlayback(data.scenario_id);
    });

    socket.on('playback_control', (data) => {
        if (data.action === 'play') {
            // Sync waktu dari pengirim
            playbackTime = data.time || 0;
            playbackSpeed = data.speed || 1;
            document.getElementById('pbSpeed').value = playbackSpeed;
            playbackPlay();
        } else if (data.action === 'pause') {
            playbackPaused = true;
            playbackTime = data.time || playbackTime;
            document.getElementById('pbBtnPlay').style.display = 'flex';
            document.getElementById('pbBtnPause').style.display = 'none';
        } else if (data.action === 'stop') {
            playbackStop();
        }
    });
}

// ════════════════════════════════════════════════════════════════
// BOOTSTRAP & EVENT LISTENERS
// ════════════════════════════════════════════════════════════════
const btnAddUnit = document.getElementById('btnAddUnit');
if (btnAddUnit) btnAddUnit.addEventListener('click', openAddUnitModal);

window.addEventListener('resize', () => {
    if (!mapData || currentMode !== 'custom' || !canvas) return;
    canvas.setWidth(wrap.offsetWidth);
    canvas.setHeight(wrap.offsetHeight);
    loadBgImage(mapData.image_path, () => {
        Object.values(unitObjs).forEach((o) => canvas.remove(o));
        unitObjs = {};
        loadUnitsCustom();
    });
});

loadMap().then(() => {
    const waitSocket = setInterval(() => {
        if (typeof socket !== 'undefined' && socket && socket.connected) {
            clearInterval(waitSocket);
            setupSocketListeners();
        }
    }, 300);
});



// ════════════════════════════════════════
// PLAYBACK ENGINE
// ════════════════════════════════════════

let playbackData = null; // data scenario
let playbackTimer = null; // interval timer
let playbackRunning = false;
let playbackPaused = false;
let playbackTime = 0; // detik dari jam mulai
let playbackDuration = 0; // total durasi dalam detik
let playbackSpeed = 1;

// Buka selector scenario
async function openScenarioSelector() {
    try {
        const res = await axios.get('/api/scenarios/list');
        const scenarios = res.data.scenarios;

        if (!scenarios.length) {
            Swal.fire({
                title: 'Belum Ada Scenario',
                html: 'Buat scenario dulu di menu <strong style="color:#00cfff">Scenarios</strong>.',
                icon: 'info',
                background: '#0d1220',
                color: '#c0d8f0',
                confirmButtonColor: '#00cfff',
            });
            return;
        }

        const options = scenarios.map(s =>
            `<option value="${s.id}">${s.name} (${s.start_time})</option>`
        ).join('');

        Swal.fire({
            title: 'Pilih Scenario',
            background: '#0d1220',
            color: '#c0d8f0',
            html: `
        <div style="text-align:left;">
          <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                        display:block;margin-bottom:6px;">SCENARIO</label>
          <select id="swalScenario"
            style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                   border-radius:6px;padding:9px 14px;font-size:12px;
                   color:#c0d8f0;outline:none;">
            ${options}
          </select>
        </div>`,
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-play"></i> Load & Play',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#22c55e',
            cancelButtonColor: '#1e2d4a',
            preConfirm: () => document.getElementById('swalScenario').value,
        }).then(async (result) => {
            if (result.isConfirmed) {
                await loadScenarioForPlayback(result.value);
            }
        });
    } catch (e) {
        toastr.error('Gagal load scenarios.');
    }
}

// Load scenario data
async function loadScenarioForPlayback(scenarioId) {
    try {
        const res = await axios.get(`/api/scenarios/${scenarioId}/playback`);
        playbackData = res.data;

        const sc = playbackData.scenario;

        // Hitung durasi total
        const allTimes = playbackData.units.flatMap(u =>
            u.waypoints.map(w => timeToSeconds(w.scheduled_time))
        );
        const startSec = timeToSeconds(sc.start_time);
        const maxSec = Math.max(...allTimes);
        playbackDuration = maxSec - startSec;
        playbackTime = 0;
        playbackSpeed = parseInt(sc.speed) || 1;

        document.getElementById('pbScenarioName').textContent = sc.name;
        document.getElementById('pbSpeed').value = playbackSpeed;
        document.getElementById('pbClock').textContent = sc.start_time;
        document.getElementById('pbProgress').style.width = '0%';

        // Render waypoint labels
        renderWaypointLabels();

        // Tampilkan playback bar
        document.getElementById('playbackBar').style.display = 'block';

        toastr.info(`Scenario "${sc.name}" siap diplay!`, '', {
            timeOut: 2000
        });

        // Emit ke semua user
        if (socket && socket.connected) {
            socket.emit('playback_load', {
                scenario_id: scenarioId,
                name: sc.name,
            });
        }

    } catch (e) {
        toastr.error('Gagal load scenario.');
    }
}

// Render label waypoint di progress bar
function renderWaypointLabels() {
    if (!playbackData) return;
    const sc = playbackData.scenario;
    const startSec = timeToSeconds(sc.start_time);
    const labels = document.getElementById('pbWaypointLabels');

    // Ambil semua waktu unik
    const times = [...new Set(
        playbackData.units.flatMap(u =>
            u.waypoints.map(w => w.scheduled_time)
        )
    )].sort();

    labels.innerHTML = times.map(t => {
        const pct = ((timeToSeconds(t) - startSec) / playbackDuration) * 100;
        return `<span style="position:absolute;left:${pct}%;
                         transform:translateX(-50%);color:#2a4060;">
              ${t.substring(0,5)}
            </span>`;
    }).join('');
    labels.style.position = 'relative';
    labels.style.height = '14px';
}

// Play
function playbackPlay() {
    if (!playbackData) return;
    playbackRunning = true;
    playbackPaused = false;
    playbackSpeed = parseInt(document.getElementById('pbSpeed').value);

    document.getElementById('pbBtnPlay').style.display = 'none';
    document.getElementById('pbBtnPause').style.display = 'flex';

    const sc = playbackData.scenario;
    const startSec = timeToSeconds(sc.start_time);

    // Clear timer lama
    if (playbackTimer) clearInterval(playbackTimer);

    // Tick setiap 100ms
    playbackTimer = setInterval(() => {
        if (!playbackRunning || playbackPaused) return;

        playbackTime += 0.1 * playbackSpeed;

        // Update jam
        const currentSec = startSec + playbackTime;
        document.getElementById('pbClock').textContent =
            secondsToTime(currentSec);

        // Update progress
        const pct = Math.min(100, (playbackTime / playbackDuration) * 100);
        document.getElementById('pbProgress').style.width = pct + '%';

        // Update posisi unit
        updateUnitPositions(currentSec);

        // Selesai
        if (playbackTime >= playbackDuration) {
            playbackStop();
            toastr.success('Scenario selesai!');
        }

    }, 100);

    // Emit play ke semua user
    if (socket && socket.connected) {
        socket.emit('playback_control', {
            action: 'play',
            scenario_id: playbackData.scenario.id,
            time: playbackTime,
            speed: playbackSpeed,
        });
    }
}

// Pause
function playbackPause() {
    playbackPaused = true;
    document.getElementById('pbBtnPlay').style.display = 'flex';
    document.getElementById('pbBtnPause').style.display = 'none';

    if (socket && socket.connected) {
        socket.emit('playback_control', {
            action: 'pause',
            time: playbackTime,
        });
    }
}

// Stop
function playbackStop() {
    playbackRunning = false;
    playbackPaused = false;
    playbackTime = 0;

    if (playbackTimer) {
        clearInterval(playbackTimer);
        playbackTimer = null;
    }

    document.getElementById('pbBtnPlay').style.display = 'flex';
    document.getElementById('pbBtnPause').style.display = 'none';
    document.getElementById('pbProgress').style.width = '0%';

    if (playbackData) {
        document.getElementById('pbClock').textContent =
            playbackData.scenario.start_time;
    }

    // Reset posisi unit ke posisi awal waypoint
    resetUnitsToStart();

    if (socket && socket.connected) {
        socket.emit('playback_control', {
            action: 'stop'
        });
    }
}

// Close playback
function closePlayback() {
    playbackStop();
    document.getElementById('playbackBar').style.display = 'none';
    playbackData = null;
}

// Update posisi unit berdasarkan waktu saat ini
function updateUnitPositions(currentSec) {
    if (!playbackData) return;

    playbackData.units.forEach(unitData => {
        const wps = unitData.waypoints;
        if (!wps.length) return;

        // Cari 2 waypoint yang mengapit waktu sekarang
        let wpFrom = null;
        let wpTo = null;

        for (let i = 0; i < wps.length - 1; i++) {
            const t1 = timeToSeconds(wps[i].scheduled_time);
            const t2 = timeToSeconds(wps[i + 1].scheduled_time);

            if (currentSec >= t1 && currentSec <= t2) {
                wpFrom = wps[i];
                wpTo = wps[i + 1];
                break;
            }
        }

        if (!wpFrom) {
            // Belum sampai waypoint pertama
            if (currentSec < timeToSeconds(wps[0].scheduled_time)) return;
            // Sudah melewati waypoint terakhir
            wpFrom = wps[wps.length - 1];
            wpTo = null;
        }

        let pos;
        if (wpTo) {
            // Interpolasi posisi antara 2 waypoint
            const t1 = timeToSeconds(wpFrom.scheduled_time);
            const t2 = timeToSeconds(wpTo.scheduled_time);
            const progress = (currentSec - t1) / (t2 - t1);

            if (currentMode === 'google') {
                pos = {
                    lat: parseFloat(wpFrom.lat) + (parseFloat(wpTo.lat) - parseFloat(wpFrom.lat)) *
                        progress,
                    lng: parseFloat(wpFrom.lng) + (parseFloat(wpTo.lng) - parseFloat(wpFrom.lng)) *
                        progress,
                };
            } else {
                pos = {
                    px: parseFloat(wpFrom.pos_x) + (parseFloat(wpTo.pos_x) - parseFloat(wpFrom.pos_x)) *
                        progress,
                    py: parseFloat(wpFrom.pos_y) + (parseFloat(wpTo.pos_y) - parseFloat(wpFrom.pos_y)) *
                        progress,
                };
            }
        } else {
            // Di posisi waypoint terakhir
            if (currentMode === 'google') {
                pos = {
                    lat: parseFloat(wpFrom.lat),
                    lng: parseFloat(wpFrom.lng)
                };
            } else {
                pos = {
                    px: parseFloat(wpFrom.pos_x),
                    py: parseFloat(wpFrom.pos_y)
                };
            }
        }

        // Move unit di canvas
        moveUnitPlayback(unitData.unit_id, pos);
    });
}

// Gerakkan unit saat playback
function moveUnitPlayback(unitId, pos) {
    if (currentMode === 'google') {
        const obj = gmapMarkers[unitId];
        if (!obj) return;
        obj.marker.setPosition(new google.maps.LatLng(pos.lat, pos.lng));
    } else {
        const obj = unitObjs[unitId];
        if (!obj) return;
        const canvasPos = percentToCanvas(pos.px, pos.py);
        obj.set({
            left: canvasPos.x,
            top: canvasPos.y
        });
        obj.setCoords();
        canvas.requestRenderAll();
    }
}

// Reset unit ke posisi waypoint pertama
function resetUnitsToStart() {
    if (!playbackData) return;
    playbackData.units.forEach(unitData => {
        const wp = unitData.waypoints[0];
        if (!wp) return;
        if (currentMode === 'google') {
            const pos = {
                lat: parseFloat(wp.lat),
                lng: parseFloat(wp.lng)
            };
            moveUnitPlayback(unitData.unit_id, pos);
        } else {
            const pos = {
                px: parseFloat(wp.pos_x),
                py: parseFloat(wp.pos_y)
            };
            moveUnitPlayback(unitData.unit_id, pos);
        }
    });
}

// Helper — konversi time string ke detik
function timeToSeconds(timeStr) {
    if (!timeStr) return 0;
    const parts = timeStr.split(':').map(Number);
    return parts[0] * 3600 + parts[1] * 60 + (parts[2] || 0);
}

// Helper — konversi detik ke time string
function secondsToTime(totalSec) {
    const h = Math.floor(totalSec / 3600);
    const m = Math.floor((totalSec % 3600) / 60);
    const s = Math.floor(totalSec % 60);
    return String(h).padStart(2, '0') + ':' +
        String(m).padStart(2, '0') + ':' +
        String(s).padStart(2, '0');
}
</script>
<?= $this->endSection() ?>