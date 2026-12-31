<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.scenario-wrap {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    background: #0a0e1a;
}

.scenario-card {
    background: #0d1220;
    border: 0.5px solid #1e2d4a;
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: border-color 0.2s;
}

.scenario-card:hover {
    border-color: #00cfff33;
}

.status-badge {
    font-size: 10px;
    padding: 2px 8px;
    border-radius: 10px;
    border: 0.5px solid;
    white-space: nowrap;
}

.status-draft {
    background: #1e2d4a18;
    color: #3a5070;
    border-color: #1e2d4a;
}

.status-active {
    background: #00cfff18;
    color: #00cfff;
    border-color: #00cfff44;
}

.status-playing {
    background: #22c55e18;
    color: #22c55e;
    border-color: #22c55e44;
}

.status-done {
    background: #f59e0b18;
    color: #f59e0b;
    border-color: #f59e0b44;
}

.action-btn {
    font-size: 10px;
    padding: 5px 10px;
    border-radius: 5px;
    cursor: pointer;
    border: 0.5px solid;
    white-space: nowrap;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="scenario-wrap">

    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;
              margin-bottom:24px;">
        <div>
            <div style="font-size:16px;font-weight:500;color:#c0d8f0;letter-spacing:1px;">
                Scenarios
            </div>
            <div style="font-size:11px;color:#3a5070;margin-top:4px;">
                Kelola skenario pergerakan unit
            </div>
        </div>
        <?php if (in_array(session()->get('role'), ['admin', 'superadmin'])): ?>
        <button onclick="openAddModal()" style="background:#00cfff18;border:0.5px solid #00cfff55;
                   color:#00cfff;font-size:12px;padding:8px 16px;
                   border-radius:6px;cursor:pointer;
                   display:flex;align-items:center;gap:8px;">
            <i class="fa fa-plus" style="font-size:11px;"></i> Buat Scenario
        </button>
        <?php endif; ?>
    </div>

    <!-- List -->
    <?php if (empty($scenarios)): ?>
    <div style="background:#0d1220;border:0.5px solid #1e2d4a;border-radius:8px;
                padding:60px;text-align:center;color:#2a4060;">
        <i class="fa fa-film" style="font-size:36px;margin-bottom:12px;display:block;"></i>
        <div style="font-size:12px;">Belum ada scenario. Buat scenario baru!</div>
    </div>
    <?php else: ?>
    <?php foreach ($scenarios as $sc): ?>
    <div class="scenario-card">

        <!-- Icon -->
        <div style="width:44px;height:44px;border-radius:10px;
                  background:#00cfff18;border:0.5px solid #00cfff33;
                  display:flex;align-items:center;justify-content:center;
                  flex-shrink:0;">
            <i class="fa fa-film" style="font-size:18px;color:#00cfff;"></i>
        </div>

        <!-- Info -->
        <div style="flex:1;min-width:0;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                <div style="font-size:14px;color:#c0d8f0;font-weight:500;">
                    <?= esc($sc['name']) ?>
                </div>
                <span class="status-badge status-<?= $sc['status'] ?>">
                    <?= strtoupper($sc['status']) ?>
                </span>
                <span style="font-size:10px;padding:2px 8px;border-radius:10px;
                       background:#3b82f618;color:#3b82f6;border:0.5px solid #3b82f644;">
                    <?= strtoupper($sc['map_type'] ?? 'CUSTOM') ?>
                </span>
            </div>
            <?php if ($sc['description']): ?>
            <div style="font-size:11px;color:#3a5070;margin-bottom:4px;">
                <?= esc($sc['description']) ?>
            </div>
            <?php endif; ?>
            <div style="font-size:10px;color:#2a4060;display:flex;gap:12px;">
                <span><i class="fa fa-clock me-1"></i>Mulai: <?= $sc['start_time'] ?></span>
                <span><i class="fa fa-gauge me-1"></i>Speed: <?= $sc['speed'] ?>x</span>
                <span><i class="fa fa-user me-1"></i><?= esc($sc['creator_name']) ?></span>
                <span><i class="fa fa-calendar me-1"></i>
                    <?= date('d M Y', strtotime($sc['created_at'])) ?>
                </span>
            </div>
        </div>

        <!-- Actions -->
        <?php if (in_array(session()->get('role'), ['admin', 'superadmin'])): ?>
        <div style="display:flex;gap:6px;flex-shrink:0;">
            <a href="/scenarios/detail/<?= $sc['id'] ?>" class="action-btn"
                style="background:#00cfff18;color:#00cfff;border-color:#00cfff44;">
                <i class="fa fa-pen"></i> Edit
            </a>
            <a href="/dashboard?scenario=<?= $sc['id'] ?>" class="action-btn"
                style="background:#22c55e18;color:#22c55e;border-color:#22c55e44;">
                <i class="fa fa-play"></i> Play
            </a>
            <a href="#" onclick="if (confirm('Hapus scenario ini?')) postTo('/scenarios/delete/<?= $sc['id'] ?>');return false;"
                class="action-btn" style="background:#ff445518;color:#ff4455;border-color:#ff445544;">
                <i class="fa fa-trash"></i>
            </a>
        </div>
        <?php endif; ?>

    </div>
    <?php endforeach; ?>
    <?php endif; ?>

</div>

<!-- Modal Tambah -->
<div id="modalAdd" style="display:none;position:fixed;inset:0;
                           background:#000000aa;z-index:1000;
                           align-items:center;justify-content:center;">
    <div style="background:#0d1220;border:0.5px solid #1e2d4a;
              border-radius:12px;padding:24px;
              width:100%;max-width:460px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:14px;font-weight:500;color:#c0d8f0;">Buat Scenario Baru</div>
            <div onclick="closeAddModal()" style="color:#3a5070;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <form action="/scenarios/store" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:14px;">
                <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                      display:block;margin-bottom:6px;">NAMA SCENARIO *</label>
                <input type="text" name="name" placeholder="cth: Latihan Operasi Alpha" style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                      border-radius:6px;padding:9px 14px;font-size:12px;
                      color:#c0d8f0;outline:none;" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                      display:block;margin-bottom:6px;">DESKRIPSI</label>
                <textarea name="description" placeholder="Keterangan scenario..." style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                         border-radius:6px;padding:9px 14px;font-size:12px;
                         color:#c0d8f0;outline:none;resize:vertical;
                         min-height:70px;font-family:inherit;"></textarea>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;">
                <div>
                    <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                        display:block;margin-bottom:6px;">JAM MULAI</label>
                    <input type="time" name="start_time" value="08:00" style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                        border-radius:6px;padding:9px 14px;font-size:12px;
                        color:#c0d8f0;outline:none;color-scheme:dark;">
                </div>
                <div>
                    <label style="font-size:11px;color:#3a5070;letter-spacing:1px;
                        display:block;margin-bottom:6px;">SPEED DEFAULT</label>
                    <select name="speed" style="width:100%;background:#0a1220;border:0.5px solid #1e2d4a;
                         border-radius:6px;padding:9px 14px;font-size:12px;
                         color:#c0d8f0;outline:none;">
                        <option value="1">1x (Normal)</option>
                        <option value="2">2x</option>
                        <option value="5">5x</option>
                        <option value="10">10x</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeAddModal()" style="flex:1;padding:9px;border-radius:6px;font-size:12px;
                       background:transparent;border:0.5px solid #1e2d4a;
                       color:#5070a0;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius:6px;font-size:12px;
                       background:#00cfff18;border:0.5px solid #00cfff55;
                       color:#00cfff;cursor:pointer;">
                    <i class="fa fa-plus me-1"></i> Buat
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openAddModal() {
    document.getElementById('modalAdd').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('modalAdd').style.display = 'none';
}
document.getElementById('modalAdd').addEventListener('click', function(e) {
    if (e.target === this) closeAddModal();
});
</script>
<?= $this->endSection() ?>