<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.users-wrap {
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

.role-badge {
    font-size:13px;
    padding: 2px 8px;
    border-radius: 3px;
    white-space: nowrap;
    border: 1px solid;
}

.role-superadmin {
    background: #C9A6F018;
    color: #C9A6F0;
    border-color: #C9A6F044;
}

.role-admin {
    background: #F2B23318;
    color: #F2B233;
    border-color: #F2B23344;
}

.role-pelaku {
    background: #6FCB8B18;
    color: #6FCB8B;
    border-color: #6FCB8B44;
}

.action-btn {
    font-size:13px;
    padding: 4px 10px;
    border-radius: 3px;
    cursor: pointer;
    border: 1px solid;
    margin-right: 4px;
    white-space: nowrap;
}

.btn-edit {
    background: #F2B23315;
    color: #F2B233;
    border-color: #F2B23344;
}

.btn-reset {
    background: #FFB45E15;
    color: #FFB45E;
    border-color: #FFB45E44;
}

.btn-del {
    background: #FF8A7815;
    color: #FF8A78;
    border-color: #FF8A7844;
}

.form-ctrl {
    width: 100%;
    background: #18242E;
    border: 1px solid #3D5262;
    border-radius: 3px;
    padding: 9px 14px;
    font-size:14px;
    color: #EDF2F5;
    outline: none;
}

.form-ctrl:focus {
    border-color: #F2B23344;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="users-wrap">

    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;
              margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-size:16px;font-weight:500;color:#EDF2F5;">
                User Management
            </div>
            <div style="font-size:14px;color:#A9BBC7;margin-top:4px;">
                Kelola akun dan role user
            </div>
        </div>
        <button onclick="openAddModal()" style="background:#F2B23318;border:1px solid #F2B23355;color:#F2B233;
                   font-size:14px;padding:8px 16px;border-radius: 3px;cursor:pointer;
                   display:flex;align-items:center;gap:8px;">
            <i class="fa fa-user-plus" style="font-size:14px;"></i> Tambah User
        </button>
    </div>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));
              gap:10px;margin-bottom:20px;">
        <?php
      $total      = count($users);
      $superadmin = count(array_filter($users, fn($u) => $u['role'] === 'superadmin'));
      $admin      = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
      $pelaku     = count(array_filter($users, fn($u) => $u['role'] === 'pelaku'));
    ?>
        <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#F2B233;"><?= $total ?></div>
            <div style="font-size:13px;color:#A9BBC7;margin-top:2px;">TOTAL USER</div>
        </div>
        <div style="background:#22313D;border:1px solid #C9A6F044;border-radius: 3px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#C9A6F0;"><?= $superadmin ?></div>
            <div style="font-size:13px;color:#A9BBC7;margin-top:2px;">SUPERADMIN</div>
        </div>
        <div style="background:#22313D;border:1px solid #F2B23344;border-radius: 3px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#F2B233;"><?= $admin ?></div>
            <div style="font-size:13px;color:#A9BBC7;margin-top:2px;">ADMIN</div>
        </div>
        <div style="background:#22313D;border:1px solid #6FCB8B44;border-radius: 3px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#6FCB8B;"><?= $pelaku ?></div>
            <div style="font-size:13px;color:#A9BBC7;margin-top:2px;">PELAKU</div>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#22313D;border:1px solid #3D5262;
              border-radius: 3px;overflow:hidden;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>NAMA</th>
                    <th>EMAIL</th>
                    <th>ROLE</th>
                    <th>DIBUAT</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;padding:40px;color:#A9BBC7;">
                        Belum ada user
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($users as $i => $user): ?>
                <tr>
                    <td style="color:#A9BBC7;"><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:30px;height:30px;border-radius:50%;
                            background:#F2B23322;border:1px solid #F2B23344;
                            display:flex;align-items:center;justify-content:center;
                            font-size:14px;color:#F2B233;font-weight:600;flex-shrink:0;">
                                <?= esc(mb_strtoupper(mb_substr($user['name'], 0, 2))) ?>
                            </div>
                            <span style="color:#EDF2F5;"><?= esc($user['name']) ?></span>
                            <?php if ($user['id'] == session()->get('user_id')): ?>
                            <span style="font-size:13px;color:#A9BBC7;">(you)</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= esc($user['email']) ?></td>
                    <td>
                        <span class="role-badge role-<?= $user['role'] ?>">
                            <?= strtoupper($user['role']) ?>
                        </span>
                    </td>
                    <td style="color:#A9BBC7;white-space:nowrap;">
                        <?= date('d M Y', strtotime($user['created_at'])) ?>
                    </td>
                    <td>
                        <?php if ($user['id'] != session()->get('user_id')): ?>
                        <button class="action-btn btn-edit" onclick="openEditModal(
                          <?= $user['id'] ?>,
                          <?= js_attr($user['name']) ?>,
                          <?= js_attr($user['email']) ?>,
                          <?= js_attr($user['role']) ?>)">
                            <i class="fa fa-pen"></i> Edit
                        </button>
                        <button class="action-btn btn-reset"
                            onclick="openResetModal(<?= $user['id'] ?>, <?= js_attr($user['name']) ?>)">
                            <i class="fa fa-key"></i> Reset PW
                        </button>
                        <button class="action-btn btn-del"
                            onclick="confirmDelete(<?= $user['id'] ?>, <?= js_attr($user['name']) ?>)">
                            <i class="fa fa-trash"></i> Hapus
                        </button>
                        <?php else: ?>
                        <span style="font-size:14px;color:#A9BBC7;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── MODAL TAMBAH ── -->
<div id="modalAdd" style="display:none;position:fixed;inset:0;background:#0F1A23aa;
                           z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
              padding:24px;width:100%;max-width:440px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#EDF2F5;">Tambah User Baru</div>
            <div onclick="closeAddModal()" style="color:#A9BBC7;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <form action="/users/store" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">NAMA LENGKAP *</label>
                <input type="text" name="name" class="form-ctrl" placeholder="Nama lengkap" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">EMAIL *</label>
                <input type="email" name="email" class="form-ctrl" placeholder="email@tracksys.com" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">PASSWORD *</label>
                <input type="password" name="password" class="form-ctrl" placeholder="Min. 6 karakter" required
                    minlength="6">
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">ROLE *</label>
                <select name="role" class="form-ctrl" required>
                    <option value="">— Pilih Role —</option>
                    <option value="superadmin">Superadmin</option>
                    <option value="admin">Admin</option>
                    <option value="pelaku">Pelaku</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeAddModal()" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:transparent;border:1px solid #3D5262;
                       color:#A9BBC7;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:#F2B23318;border:1px solid #F2B23355;
                       color:#F2B233;cursor:pointer;">
                    <i class="fa fa-user-plus me-1"></i> Tambah
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL EDIT ── -->
<div id="modalEdit" style="display:none;position:fixed;inset:0;background:#0F1A23aa;
                            z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
              padding:24px;width:100%;max-width:440px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#EDF2F5;">Edit User</div>
            <div onclick="closeEditModal()" style="color:#A9BBC7;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <form id="editForm" action="" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">NAMA LENGKAP *</label>
                <input type="text" id="editName" name="name" class="form-ctrl" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">EMAIL *</label>
                <input type="email" id="editEmail" name="email" class="form-ctrl" required>
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">ROLE *</label>
                <select id="editRole" name="role" class="form-ctrl" required>
                    <option value="superadmin">Superadmin</option>
                    <option value="admin">Admin</option>
                    <option value="pelaku">Pelaku</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeEditModal()" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:transparent;border:1px solid #3D5262;
                       color:#A9BBC7;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:#F2B23318;border:1px solid #F2B23355;
                       color:#F2B233;cursor:pointer;">
                    <i class="fa fa-floppy-disk me-1"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL RESET PASSWORD ── -->
<div id="modalReset" style="display:none;position:fixed;inset:0;background:#0F1A23aa;
                             z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#22313D;border:1px solid #3D5262;border-radius: 3px;
              padding:24px;width:100%;max-width:400px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#EDF2F5;">Reset Password</div>
            <div onclick="closeResetModal()" style="color:#A9BBC7;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <div id="resetUserName" style="font-size:14px;color:#A9BBC7;margin-bottom:16px;"></div>
        <form id="resetForm" action="" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#A9BBC7;
                      display:block;margin-bottom:6px;">PASSWORD BARU *</label>
                <input type="password" name="new_password" id="newPassword" class="form-ctrl"
                    placeholder="Min. 6 karakter" required minlength="6">
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeResetModal()" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:transparent;border:1px solid #3D5262;
                       color:#A9BBC7;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius: 3px;font-size:14px;
                       background:#FFB45E18;border:1px solid #FFB45E55;
                       color:#FFB45E;cursor:pointer;">
                    <i class="fa fa-key me-1"></i> Reset
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// ── Modal Add ──
function openAddModal() {
    document.getElementById('modalAdd').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('modalAdd').style.display = 'none';
}

// ── Modal Edit ──
function openEditModal(id, name, email, role) {
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editRole').value = role;
    document.getElementById('editForm').action = '/users/update/' + id;
    document.getElementById('modalEdit').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('modalEdit').style.display = 'none';
}

// ── Modal Reset Password ──
function openResetModal(id, name) {
    document.getElementById('resetUserName').textContent =
        'Reset password untuk: ' + name;
    document.getElementById('resetForm').action = '/users/reset-password/' + id;
    document.getElementById('newPassword').value = '';
    document.getElementById('modalReset').style.display = 'flex';
}

function closeResetModal() {
    document.getElementById('modalReset').style.display = 'none';
}

// ── Confirm Delete ──
function confirmDelete(id, name) {
    Swal.fire({
        title: 'Hapus User?',
        html: 'User <strong style="color:#F2B233">' + escHtml(name) +
            '</strong> akan dihapus permanen.',
        icon: 'warning',
        background: '#22313D',
        color: '#EDF2F5',
        showCancelButton: true,
        confirmButtonColor: '#FF8A78',
        cancelButtonColor: '#A9BBC7',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            postTo('/users/delete/' + id);
        }
    });
}

// ── Tutup modal klik backdrop ──
['modalAdd', 'modalEdit', 'modalReset'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) this.style.display = 'none';
    });
});
</script>
<?= $this->endSection() ?>