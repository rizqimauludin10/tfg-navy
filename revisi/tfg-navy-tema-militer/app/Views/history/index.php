<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.history-table-wrap {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    background: #18242E;
}

.tbl {
    width: 100%;
    border-collapse: collapse;
    font-size:14px;
}

.tbl th {
    font-size:13px;
    color: #A9BBC7;
    
    padding: 10px 14px;
    border-bottom: 1px solid #3D5262;
    text-align: left;
    white-space: nowrap;
    background: #22313D;
    position: sticky;
    top: 0;
    z-index: 1;
}

.tbl td {
    padding: 10px 14px;
    border-bottom: 1px solid #18242E;
    color: #A9BBC7;
    vertical-align: middle;
}

.tbl tr:hover td {
    background: #22313D;
}

.type-badge {
    font-size:13px;
    padding: 2px 8px;
    border-radius: 3px;
    background: #F2B23318;
    color: #F2B233;
    border: 1px solid #F2B23333;
    white-space: nowrap;
}

.filter-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-select {
    background: #22313D;
    border: 1px solid #3D5262;
    border-radius: 3px;
    padding: 7px 12px;
    font-size:14px;
    color: #A9BBC7;
    outline: none;
    cursor: pointer;
}

.filter-select:focus {
    border-color: #F2B23344;
}

.filter-input {
    background: #22313D;
    border: 1px solid #3D5262;
    border-radius: 3px;
    padding: 7px 12px;
    font-size:14px;
    color: #A9BBC7;
    outline: none;
}

.filter-input:focus {
    border-color: #F2B23344;
}

.btn-filter {
    background: #F2B23318;
    border: 1px solid #F2B23344;
    color: #F2B233;
    font-size:14px;
    padding: 7px 14px;
    border-radius: 3px;
    cursor: pointer;
    white-space: nowrap;
}

.btn-filter:hover {
    background: #F2B23328;
}

.btn-reset {
    background: transparent;
    border: 1px solid #3D5262;
    color: #A9BBC7;
    font-size:14px;
    padding: 7px 14px;
    border-radius: 3px;
    cursor: pointer;
}

.btn-reset:hover {
    border-color: #A9BBC7;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #A9BBC7;
}

.empty-state i {
    font-size:36px;
    margin-bottom: 12px;
    display: block;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="history-table-wrap">

    <!-- Header -->
    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;
            margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-size:16px;font-weight:500;color:#EDF2F5;">
                Position History
            </div>
            <div style="font-size:14px;color:#A9BBC7;margin-top:4px;">
                Log seluruh pergerakan unsur
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <div style="font-size:14px;color:#A9BBC7;" id="totalCount">Memuat...</div>

            <?php if (in_array(session()->get('role'), ['admin','superadmin'])): ?>
            <!-- Reset per unit -->
            <button onclick="resetUnitHistory()" style="background:#FFB45E18;border:1px solid #FFB45E44;
                   color:#FFB45E;font-size:14px;padding:7px 14px;
                   border-radius: 3px;cursor:pointer;
                   display:flex;align-items:center;gap:6px;">
                <i class="fa fa-rotate-left" style="font-size:14px;"></i> Reset Per Unit
            </button>
            <?php endif; ?>

            <?php if (session()->get('role') === 'superadmin'): ?>
            <!-- Reset semua -->
            <button onclick="resetAllHistory()" style="background:#FF8A7818;border:1px solid #FF8A7844;
                   color:#FF8A78;font-size:14px;padding:7px 14px;
                   border-radius: 3px;cursor:pointer;
                   display:flex;align-items:center;gap:6px;">
                <i class="fa fa-trash" style="font-size:14px;"></i> Reset Semua
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
              padding:14px 16px;margin-bottom:16px;">
        <div class="filter-bar">
            <!-- Filter by unit -->
            <select class="filter-select" id="filterUnit">
                <option value="">Semua Unit</option>
                <?php foreach ($units as $unit): ?>
                <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Filter by date -->
            <input type="date" class="filter-input" id="filterDate" style="color-scheme:dark;">

            <!-- Filter by limit -->
            <select class="filter-select" id="filterLimit">
                <option value="50">50 data</option>
                <option value="100">100 data</option>
                <option value="200">200 data</option>
                <option value="500">500 data</option>
            </select>

            <button class="btn-filter" onclick="loadHistory()">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <button class="btn-reset" onclick="resetFilter()">
                <i class="fa fa-rotate-left me-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
              overflow:hidden;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>UNIT</th>
                    <th>JENIS</th>
                    <th>POS X</th>
                    <th>POS Y</th>
                    <th>DIPINDAHKAN OLEH</th>
                    <th>WAKTU</th>
                </tr>
            </thead>
            <tbody id="historyTableBody">
                <tr>
                    <td colspan="7" style="text-align:center;padding:40px;color:#A9BBC7;">
                        <i class="fa fa-spinner fa-spin"></i> Memuat data...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
async function loadHistory() {
    const unitId = document.getElementById('filterUnit').value;
    const date = document.getElementById('filterDate').value;
    const limit = document.getElementById('filterLimit').value;

    const params = new URLSearchParams();
    if (unitId) params.append('unit_id', unitId);
    if (date) params.append('date', date);
    if (limit) params.append('limit', limit);

    const tbody = document.getElementById('historyTableBody');
    tbody.innerHTML = `
      <tr>
        <td colspan="7" style="text-align:center;padding:40px;color:#A9BBC7;">
          <i class="fa fa-spinner fa-spin"></i> Memuat...
        </td>
      </tr>`;

    try {
        const res = await axios.get('/api/history?' + params.toString());
        const history = res.data.history;

        document.getElementById('totalCount').textContent =
            `Total: ${history.length} data`;

        if (!history.length) {
            tbody.innerHTML = `
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="fa fa-clock-rotate-left"></i>
                Tidak ada data histori
              </div>
            </td>
          </tr>`;
            return;
        }

        tbody.innerHTML = history.map((h, i) => `
        <tr>
          <td style="color:#A9BBC7;">${i + 1}</td>
          <td style="color:#EDF2F5;font-weight:500;">${escHtml(h.unit_name || '—')}</td>
          <td>
            <span class="type-badge">${escHtml(h.type_name || '—')}</span>
          </td>
          <td style="font-family:monospace;color:#F2B233;">
            ${h.lat ? parseFloat(h.lat).toFixed(6) + '°' : (parseFloat(h.pos_x) * 100).toFixed(2) + '%'}
          </td>
          <td style="font-family:monospace;color:#F2B233;">
            ${h.lng ? parseFloat(h.lng).toFixed(6) + '°' : (parseFloat(h.pos_y) * 100).toFixed(2) + '%'}
          </td>
          <td>${escHtml(h.moved_by_name || '—')}</td>
          <td style="color:#A9BBC7;white-space:nowrap;">
            ${formatTime(h.timestamp)}
          </td>
        </tr>`).join('');

    } catch (e) {
        tbody.innerHTML = `
        <tr>
          <td colspan="7" style="text-align:center;padding:40px;color:#FF8A78;">
            Gagal memuat data histori.
          </td>
        </tr>`;
    }
}

// Inisialisasi socket di halaman history
// (socket sudah diinit di layouts/main.php)
// Cukup listen event reset untuk reload table otomatis

const waitSocketHistory = setInterval(() => {
    if (typeof socket !== 'undefined' && socket) {
        clearInterval(waitSocketHistory);

        socket.on('history_reset_all', () => {
            loadHistory();
        });

        socket.on('history_reset_unit', () => {
            loadHistory();
        });
    }
}, 300);

// ── Reset Semua History ──
function resetAllHistory() {
    Swal.fire({
        title: 'Reset Semua History?',
        html: `
      <div style="text-align:left;">
        <p style="font-size:15px;color:#A9BBC7;margin-bottom:12px;">
          Tindakan ini akan:
        </p>
        <div style="font-size:14px;color:#A9BBC7;line-height:2;">
          ✅ Unit tetap ada di peta pada posisi terakhir<br>
          🗑️ Semua log pergerakan akan dihapus<br>
          🔄 Trail semua unit akan direset<br>
          ⚠️ Semua unit perlu Set Titik Awal ulang
        </div>
      </div>`,
        icon: 'warning',
        background: '#22313D',
        color: '#EDF2F5',
        showCancelButton: true,
        confirmButtonColor: '#FF8A78',
        cancelButtonColor: '#A9BBC7',
        confirmButtonText: '<i class="fa fa-trash"></i> Ya, Reset Semua!',
        cancelButtonText: 'Batal',
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                await axios.post('/api/history/reset-all');

                toastr.success('Semua history berhasil direset!');

                // Reload table
                loadHistory();

                // Emit ke semua user agar trail di canvas dibersihkan
                if (typeof socket !== 'undefined' && socket && socket.connected) {
                    socket.emit('history_reset_all', {});
                }

            } catch (e) {
                toastr.error(apiError(e, 'Gagal reset history.'));
            }
        }
    });
}

// ── Reset History Per Unit ──
async function resetUnitHistory() {
    // Ambil daftar unit dari API
    try {
        const res = await axios.get('/api/units');
        const units = res.data.units;

        if (!units.length) {
            Swal.fire({
                title: 'Tidak Ada Unit',
                text: 'Belum ada unit yang terdaftar.',
                icon: 'info',
                background: '#22313D',
                color: '#EDF2F5',
                confirmButtonColor: '#F2B233',
            });
            return;
        }

        const options = units.map(u =>
            `<option value="${u.id}">${escHtml(u.name)} (${escHtml(u.type_name || '?')})</option>`
        ).join('');

        Swal.fire({
            title: 'Reset History Per Unit',
            background: '#22313D',
            color: '#EDF2F5',
            html: `
        <div style="text-align:left;">
          <label style="font-size:14px;color:#A9BBC7;
                        display:block;margin-bottom:6px;">PILIH UNIT</label>
          <select id="swalResetUnit"
            style="width:100%;background:#18242E;border:1px solid #3D5262;
                   border-radius: 3px;padding:9px 14px;font-size:14px;
                   color:#EDF2F5;outline:none;">
            ${options}
          </select>
          <div style="margin-top:12px;font-size:14px;color:#A9BBC7;
                      background:#18242E;border:1px solid #3D5262;
                      border-radius: 3px;padding:10px;line-height:1.8;">
            ✅ Unit tetap di peta<br>
            🗑️ Log pergerakan unit ini dihapus<br>
            🔄 Trail unit ini direset
          </div>
        </div>`,
            showCancelButton: true,
            confirmButtonColor: '#FFB45E',
            cancelButtonColor: '#A9BBC7',
            confirmButtonText: '<i class="fa fa-rotate-left"></i> Reset Unit Ini',
            cancelButtonText: 'Batal',
            preConfirm: () => {
                return document.getElementById('swalResetUnit').value;
            }
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const unitId = result.value;
                    const unitName = units.find(u => u.id == unitId)?.name || '';

                    await axios.post('/api/history/reset-unit/' + unitId);

                    toastr.success(`History ${unitName} berhasil direset!`);

                    // Reload table
                    loadHistory();

                    // Emit ke semua user
                    if (typeof socket !== 'undefined' && socket && socket.connected) {
                        socket.emit('history_reset_unit', {
                            unit_id: unitId
                        });
                    }

                } catch (e) {
                    toastr.error(apiError(e, 'Gagal reset history unit.'));
                }
            }
        });

    } catch (e) {
        toastr.error('Gagal mengambil data unit.');
    }
}

function resetFilter() {
    document.getElementById('filterUnit').value = '';
    document.getElementById('filterDate').value = '';
    document.getElementById('filterLimit').value = '50';
    loadHistory();
}

function formatTime(ts) {
    if (!ts) return '—';
    const d = new Date(ts);
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    }) + ' ' + d.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}

// Load saat halaman buka
loadHistory();
</script>
<?= $this->endSection() ?>