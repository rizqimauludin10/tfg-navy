<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.detail-wrap {
    flex: 1;
    display: flex;
    overflow: hidden;
}

/* Left — unit list */
.unit-panel {
    width: 220px;
    background: #0d1220;
    border-right: 0.5px solid #1e2d4a;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    overflow: hidden;
}

.panel-hdr {
    padding: 14px 16px;
    border-bottom: 0.5px solid #1e2d4a;
    font-size: 11px;
    color: #2a4060;
    letter-spacing: 2px;
}

.unit-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    cursor: pointer;
    border-bottom: 0.5px solid #0e1a2a;
    transition: background 0.15s;
}

.unit-btn:hover {
    background: #0e1a2a;
}

.unit-btn.active {
    background: #0e2040;
    border-left: 2px solid #00cfff;
}

.unit-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* Right — waypoint editor */
.waypoint-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.wp-toolbar {
    padding: 14px 20px;
    border-bottom: 0.5px solid #1e2d4a;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: #0d1220;
    flex-shrink: 0;
}

.wp-list {
    flex: 1;
    overflow-y: auto;
    padding: 16px 20px;
}

.wp-item {
    background: #0d1220;
    border: 0.5px solid #1e2d4a;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.wp-seq {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #00cfff18;
    border: 0.5px solid #00cfff44;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    color: #00cfff;
    font-weight: 500;
    flex-shrink: 0;
}

.wp-input {
    background: #0a1220;
    border: 0.5px solid #1e2d4a;
    border-radius: 5px;
    padding: 6px 10px;
    font-size: 11px;
    color: #c0d8f0;
    outline: none;
}

.wp-input:focus {
    border-color: #00cfff44;
}

.btn-sm {
    font-size: 11px;
    padding: 6px 12px;
    border-radius: 5px;
    cursor: pointer;
    border: 0.5px solid;
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="detail-wrap">

    <!-- Left Panel — Units -->
    <div class="unit-panel">
        <div class="panel-hdr">PILIH UNIT</div>
        <div style="flex:1;overflow-y:auto;">
            <?php foreach ($units as $unit): ?>
            <div class="unit-btn" id="unitBtn_<?= $unit['id'] ?>" onclick="selectUnit(<?= $unit['id'] ?>, <?= js_attr($unit['name']) ?>,
                               <?= js_attr($unit['color'] ?? '#00cfff') ?>,
                               <?= js_attr($unit['type_name'] ?? '') ?>)">
                <div class="unit-dot" style="background:<?= $unit['color'] ?? '#00cfff' ?>"></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:12px;color:#c0d8f0;white-space:nowrap;
                      overflow:hidden;text-overflow:ellipsis;">
                        <?= esc($unit['name']) ?>
                    </div>
                    <div style="font-size:10px;color:#2a4060;"><?= esc($unit['type_name'] ?? '') ?></div>
                </div>
                <!-- Waypoint count badge -->
                <?php
          $wpCount = count(array_filter(
            $scenario['waypoints'],
            fn($w) => $w['unit_id'] == $unit['id']
          ));
        ?>
                <?php if ($wpCount > 0): ?>
                <span style="font-size:10px;background:#00cfff18;color:#00cfff;
                     border:0.5px solid #00cfff44;border-radius:10px;
                     padding:1px 6px;"><?= $wpCount ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Scenario Info -->
        <div style="padding:12px 16px;border-top:0.5px solid #1e2d4a;">
            <div style="font-size:10px;color:#2a4060;margin-bottom:8px;letter-spacing:1px;">
                INFO SCENARIO
            </div>
            <div style="font-size:11px;color:#3a5070;line-height:1.8;">
                <div>Mulai: <span style="color:#00cfff"><?= $scenario['start_time'] ?></span></div>
                <div>Speed: <span style="color:#00cfff"><?= $scenario['speed'] ?>x</span></div>
                <div>Map: <span style="color:#00cfff"><?= $map['map_type'] ?? 'custom' ?></span></div>
            </div>
            <a href="/scenarios" style="display:block;margin-top:10px;font-size:11px;
                color:#3a5070;text-decoration:none;">
                ← Kembali
            </a>
        </div>
    </div>

    <!-- Right Panel — Waypoint Editor -->
    <div class="waypoint-panel">

        <!-- Toolbar -->
        <div class="wp-toolbar">
            <div>
                <div style="font-size:14px;color:#c0d8f0;font-weight:500;" id="selectedUnitName">
                    Pilih unit untuk edit waypoints
                </div>
                <div style="font-size:11px;color:#3a5070;margin-top:2px;" id="selectedUnitInfo">—</div>
            </div>
            <div style="display:flex;gap:8px;">
                <button id="btnImportHistory" onclick="importFromHistory()" class="btn-sm"
                    style="display:none;background:#f59e0b18;border-color:#f59e0b44;color:#f59e0b;">
                    <i class="fa fa-clock-rotate-left"></i> Import History
                </button>
                <button id="btnAddWp" onclick="addWaypoint()" class="btn-sm"
                    style="display:none;background:#00cfff18;border-color:#00cfff44;color:#00cfff;">
                    <i class="fa fa-plus"></i> Tambah Titik
                </button>
                <button id="btnSaveWp" onclick="saveWaypoints()" class="btn-sm"
                    style="display:none;background:#22c55e18;border-color:#22c55e44;color:#22c55e;">
                    <i class="fa fa-floppy-disk"></i> Simpan
                </button>
            </div>
        </div>

        <!-- Waypoint List -->
        <div class="wp-list" id="waypointList">
            <div style="text-align:center;padding:60px;color:#2a4060;">
                <i class="fa fa-map-pin" style="font-size:36px;margin-bottom:12px;display:block;"></i>
                <div style="font-size:12px;">Pilih unit di sebelah kiri untuk mulai input waypoints</div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const SCENARIO_ID = <?= $scenario['id'] ?>;
const MAP_TYPE = '<?= $map['map_type'] ?? 'custom' ?>';

// Data waypoints dari server (digroup by unit)
let serverWaypoints = <?= js_value($scenario['waypoints']) ?>;

let selectedUnitId = null;
let selectedUnitName = null;
let selectedColor = '#00cfff';
let waypoints = []; // waypoints untuk unit yang dipilih
let waypointsDirty = false; // ada perubahan yang belum disimpan

function selectUnit(unitId, unitName, color, typeName) {
    // Jangan sampai waypoint yang belum disimpan hilang diam-diam
    if (waypointsDirty && !confirm(`Waypoint ${selectedUnitName} belum disimpan. Pindah unit dan buang perubahannya?`)) {
        return;
    }
    waypointsDirty = false;

    selectedUnitId = unitId;
    selectedUnitName = unitName;
    selectedColor = color;

    // Update active state
    document.querySelectorAll('.unit-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('unitBtn_' + unitId).classList.add('active');

    // Update header
    document.getElementById('selectedUnitName').textContent = unitName;
    document.getElementById('selectedUnitInfo').textContent =
        typeName + ' — ' + (MAP_TYPE === 'google' ? 'Koordinat Lat/Lng' : 'Koordinat X/Y');

    // Show buttons
    document.getElementById('btnAddWp').style.display = 'flex';
    document.getElementById('btnSaveWp').style.display = 'flex';
    document.getElementById('btnImportHistory').style.display = 'flex';

    // Load waypoints unit ini dari server data
    waypoints = serverWaypoints
        .filter(w => w.unit_id == unitId)
        .map(w => ({
            pos_x: w.pos_x,
            pos_y: w.pos_y,
            lat: w.lat,
            lng: w.lng,
            scheduled_time: w.scheduled_time,
            label: w.label || '',
        }));

    renderWaypoints();
}

function renderWaypoints() {
    const list = document.getElementById('waypointList');

    if (!waypoints.length) {
        list.innerHTML = `
        <div style="text-align:center;padding:40px;color:#2a4060;">
          <i class="fa fa-map-pin"
             style="font-size:28px;margin-bottom:10px;display:block;"></i>
          <div style="font-size:12px;">Belum ada waypoint. Klik "Tambah Titik"!</div>
        </div>`;
        return;
    }

    list.innerHTML = waypoints.map((wp, i) => `
      <div class="wp-item">
        <div class="wp-seq" style="background:${selectedColor}18;
             border-color:${selectedColor}44;color:${selectedColor};">
          ${i + 1}
        </div>

        <!-- Koordinat -->
        ${MAP_TYPE === 'google' ? `
          <div style="display:flex;gap:6px;flex:1;">
            <div style="flex:1;">
              <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">LATITUDE</div>
              <input class="wp-input" style="width:100%;"
                     type="number" step="any"
                     value="${wp.lat ?? ''}"
                     placeholder="-6.2088"
                     onchange="waypoints[${i}].lat = parseFloat(this.value)">
            </div>
            <div style="flex:1;">
              <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">LONGITUDE</div>
              <input class="wp-input" style="width:100%;"
                     type="number" step="any"
                     value="${wp.lng ?? ''}"
                     placeholder="106.8456"
                     onchange="waypoints[${i}].lng = parseFloat(this.value)">
            </div>
          </div>
        ` : `
          <div style="display:flex;gap:6px;flex:1;">
            <div style="flex:1;">
              <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">POS X (0–1)</div>
              <input class="wp-input" style="width:100%;"
                     type="number" step="0.01" min="0" max="1"
                     value="${wp.pos_x ?? ''}"
                     placeholder="0.50"
                     onchange="waypoints[${i}].pos_x = parseFloat(this.value)">
            </div>
            <div style="flex:1;">
              <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">POS Y (0–1)</div>
              <input class="wp-input" style="width:100%;"
                     type="number" step="0.01" min="0" max="1"
                     value="${wp.pos_y ?? ''}"
                     placeholder="0.50"
                     onchange="waypoints[${i}].pos_y = parseFloat(this.value)">
            </div>
          </div>
        `}

        <!-- Jam -->
        <div style="flex:0 0 100px;">
          <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">JAM</div>
          <input class="wp-input" style="width:100%;"
                 type="time"
                 value="${wp.scheduled_time || '08:00'}"
                 style="color-scheme:dark;"
                 onchange="waypoints[${i}].scheduled_time = this.value">
        </div>

        <!-- Label -->
        <div style="flex:0 0 120px;">
          <div style="font-size:10px;color:#2a4060;margin-bottom:3px;">LABEL</div>
          <input class="wp-input" style="width:100%;"
                 type="text"
                 value="${escHtml(wp.label || '')}"
                 placeholder="cth: Titik A"
                 onchange="waypoints[${i}].label = this.value">
        </div>

        <!-- Delete -->
        <button onclick="removeWaypoint(${i})"
                style="background:#ff445515;border:0.5px solid #ff445544;
                       color:#ff4455;border-radius:5px;padding:6px 8px;
                       cursor:pointer;flex-shrink:0;">
          <i class="fa fa-trash" style="font-size:10px;"></i>
        </button>
      </div>
    `).join('');
}

function addWaypoint() {
    const lastWp = waypoints[waypoints.length - 1];
    // Ambil jam terakhir + 30 menit
    let nextTime = '08:00';
    if (lastWp && lastWp.scheduled_time) {
        const [h, m] = lastWp.scheduled_time.split(':').map(Number);
        const total = (h * 60 + m + 30) % 1440; // lewat 24:00 lanjut ke hari berikutnya
        nextTime = String(Math.floor(total / 60)).padStart(2, '0') + ':' +
            String(total % 60).padStart(2, '0');
    }

    waypoints.push({
        pos_x: lastWp ? lastWp.pos_x : 0.5,
        pos_y: lastWp ? lastWp.pos_y : 0.5,
        lat: lastWp ? lastWp.lat : null,
        lng: lastWp ? lastWp.lng : null,
        scheduled_time: nextTime,
        label: '',
    });
    waypointsDirty = true;
    renderWaypoints();
}

document.getElementById('waypointList').addEventListener('change', () => {
    waypointsDirty = true;
});
window.addEventListener('beforeunload', (e) => {
    if (waypointsDirty) e.preventDefault();
});

function removeWaypoint(index) {
    waypoints.splice(index, 1);
    waypointsDirty = true;
    renderWaypoints();
}

async function saveWaypoints() {
    if (!selectedUnitId) return;
    try {
        await axios.post(`/api/scenarios/${SCENARIO_ID}/waypoints`, {
            unit_id: selectedUnitId,
            waypoints: waypoints,
        });
        toastr.success(`Waypoints ${selectedUnitName} berhasil disimpan!`);

        waypointsDirty = false;

        // Update server data
        serverWaypoints = serverWaypoints.filter(w => w.unit_id != selectedUnitId);
        waypoints.forEach((wp, i) => {
            serverWaypoints.push({
                ...wp,
                unit_id: selectedUnitId,
                sequence: i + 1
            });
        });

        // Update badge count
        const badge = document.querySelector(`#unitBtn_${selectedUnitId} span`);
        if (badge) {
            badge.textContent = waypoints.length;
        } else if (waypoints.length > 0) {
            const btn = document.getElementById(`unitBtn_${selectedUnitId}`);
            btn.insertAdjacentHTML('beforeend',
                `<span style="font-size:10px;background:#00cfff18;color:#00cfff;
                        border:0.5px solid #00cfff44;border-radius:10px;
                        padding:1px 6px;">${waypoints.length}</span>`);
        }

    } catch (e) {
        toastr.error(apiError(e, 'Gagal menyimpan waypoints.'));
    }
}

async function importFromHistory() {
    if (!selectedUnitId) return;
    Swal.fire({
        title: 'Import dari History',
        html: `
        <div style="text-align:left;">
          <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                        display:block;margin-bottom:6px;">
            JUMLAH DATA HISTORY
          </label>
          <select id="swalLimit"
            style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                   border-radius:6px;padding:9px 14px;font-size:12px;
                   color:#c0d8f0;outline:none;">
            <option value="10">10 titik terakhir</option>
            <option value="20" selected>20 titik terakhir</option>
            <option value="50">50 titik terakhir</option>
          </select>
          <div style="margin-top:10px;font-size:11px;color:#3a5070;
                      background:#0a1220;border:0.5px solid #1e2d4a;
                      border-radius:6px;padding:10px;line-height:1.8;">
            ⚠️ Waypoints yang ada akan diganti dengan data history
          </div>
        </div>`,
        background: '#0d1220',
        color: '#c0d8f0',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#1e2d4a',
        confirmButtonText: '<i class="fa fa-clock-rotate-left"></i> Import',
        cancelButtonText: 'Batal',
        preConfirm: () => document.getElementById('swalLimit').value,
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const limit = result.value;
                const res = await axios.post(
                    `/api/scenarios/${SCENARIO_ID}/import-history`, {
                        unit_id: selectedUnitId,
                        limit: parseInt(limit)
                    }
                );
                toastr.success(res.data.message);

                // Reload waypoints
                const wp = await axios.get(`/api/scenarios/${SCENARIO_ID}/playback`);
                serverWaypoints = wp.data.scenario.waypoints || [];
                waypoints = serverWaypoints
                    .filter(w => w.unit_id == selectedUnitId)
                    .map(w => ({
                        pos_x: w.pos_x,
                        pos_y: w.pos_y,
                        lat: w.lat,
                        lng: w.lng,
                        scheduled_time: w.scheduled_time,
                        label: w.label || '',
                    }));
                waypointsDirty = false;
                renderWaypoints();
            } catch (e) {
                toastr.error(e.response?.data?.message || 'Gagal import history.');
            }
        }
    });
}
</script>
<?= $this->endSection() ?>