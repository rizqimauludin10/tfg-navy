<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.sc-wrap { flex: 1; overflow-y: auto; padding: 24px; }
.sc-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.sc-head h1 { margin: 0; font-size: 22px; font-weight: 600; }
.sc-row { background: #22313D; border: 1px solid #3D5262; border-radius: 3px; padding: 14px 16px; margin-bottom: 10px; display: flex; align-items: center; gap: 16px; }
.sc-info { flex: 1; min-width: 0; }
.sc-info h2 { margin: 0; font-size: 18px; font-weight: 600; overflow-wrap: anywhere; }
.sc-info p { margin: 2px 0 0; color: #A9BBC7; }
.sc-acts { display: flex; gap: 6px; flex-shrink: 0; }
.sc-btn { min-height: 40px; padding: 0 14px; border: 1px solid #6B8292; border-radius: 3px; background: #22313D; color: #EDF2F5; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; cursor: pointer; }
.sc-btn.main { background: #F2B233; border-color: #F2B233; color: #14202A; }
.sc-row { border-left: 4px solid #F2B233 !important; }
.sc-head h1 { font: 700 34px/1 'Barlow Condensed', sans-serif !important; }
.sc-empty { background: #22313D; border: 1px dashed #6B8292; border-radius: 3px; padding: 48px; text-align: center; color: #A9BBC7; }
#modalAdd { display: none; position: fixed; inset: 0; background: #0F1A2399; z-index: 1000; align-items: center; justify-content: center; }
#modalAdd form { background: #22313D; border-radius: 3px; padding: 24px; width: 100%; max-width: 460px; margin: 20px; display: flex; flex-direction: column; gap: 14px; }
#modalAdd h2 { margin: 0; font-size: 20px; font-weight: 600; }
#modalAdd label { display: flex; flex-direction: column; gap: 4px; font-weight: 600; }
#modalAdd input, #modalAdd textarea { border: 1px solid #6B8292; border-radius: 3px; padding: 9px 12px; font-weight: 400; color: #EDF2F5; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $canEdit = in_array(session()->get('role'), ['admin', 'superadmin'], true); ?>
<div class="sc-wrap">
    <div class="sc-head">
        <h1>Skenario</h1>
        <?php if ($canEdit): ?>
        <button class="sc-btn main" onclick="openAddModal()">Buat skenario</button>
        <?php endif; ?>
    </div>

    <?php if (empty($scenarios)): ?>
    <div class="sc-empty">Belum ada skenario.</div>
    <?php endif; ?>

    <?php foreach ($scenarios as $sc): ?>
    <div class="sc-row">
        <div class="sc-info">
            <h2><?= esc($sc['name']) ?></h2>
            <?php if ($sc['description']): ?>
            <p><?= esc($sc['description']) ?></p>
            <?php endif; ?>
            <p><?= $sc['phase_count'] ? (int) $sc['phase_count'] . ' fase' : 'Versi lama, dikonversi saat dibuka' ?>,
                peta <?= esc($sc['map_name'] ?? 'sudah dihapus') ?>,
                dibuat <?= esc($sc['creator_name'] ?? 'user terhapus') ?> <?= date('d/m/Y', strtotime($sc['created_at'])) ?></p>
        </div>
        <div class="sc-acts">
            <a class="sc-btn <?= $canEdit ? '' : 'main' ?>" href="/scenarios/paparan/<?= $sc['id'] ?>">Paparan</a>
            <?php if ($canEdit): ?>
            <a class="sc-btn main" href="/scenarios/susun/<?= $sc['id'] ?>">Susun</a>
            <button class="sc-btn" onclick="postTo('/scenarios/duplicate/<?= $sc['id'] ?>')">Duplikat</button>
            <button class="sc-btn" aria-label="Hapus <?= esc($sc['name'], 'attr') ?>" onclick="if (confirm('Hapus skenario ini?')) postTo('/scenarios/delete/<?= $sc['id'] ?>')"><i class="fa fa-trash"></i></button>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($canEdit): ?>
<div id="modalAdd">
    <form action="/scenarios/store" method="POST">
        <?= csrf_field() ?>
        <h2>Buat skenario</h2>
        <label>Nama<input name="name" id="newName" maxlength="150" placeholder="cth: Latihan Operasi Alpha" required></label>
        <label>Keterangan (opsional)<textarea name="description" rows="3"></textarea></label>
        <div style="display:flex;gap:8px;justify-content:flex-end;">
            <button type="button" class="sc-btn" onclick="closeAddModal()">Batal</button>
            <button class="sc-btn main">Buat dan susun</button>
        </div>
    </form>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openAddModal() {
    document.getElementById('modalAdd').style.display = 'flex';
    document.getElementById('newName').focus();
}

function closeAddModal() {
    document.getElementById('modalAdd').style.display = 'none';
}
</script>
<?= $this->endSection() ?>
