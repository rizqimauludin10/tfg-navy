<?= $this->extend('layouts/main') ?>

<?= $this->section('extra_css') ?>
<style>
.users-wrap {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    background: #E9EFF1;
}

.tbl {
    width: 100%;
    border-collapse: collapse;
    font-size:14px;
}

.tbl th {
    font-size:13px;
    color: #40566A;
    
    padding: 10px 14px;
    border-bottom: 1px solid #C6D2D9;
    text-align: left;
    white-space: nowrap;
    background: #FFFFFF;
    position: sticky;
    top: 0;
    z-index: 1;
}

.tbl td {
    padding: 10px 14px;
    border-bottom: 1px solid #F4F7F8;
    color: #40566A;
    vertical-align: middle;
}

.tbl tr:hover td {
    background: #FFFFFF;
}

.role-badge {
    font-size:13px;
    padding: 2px 8px;
    border-radius: 10px;
    white-space: nowrap;
    border: 1px solid;
}

.role-superadmin {
    background: #7A3FB018;
    color: #7A3FB0;
    border-color: #7A3FB044;
}

.role-admin {
    background: #1459A818;
    color: #1459A8;
    border-color: #1459A844;
}

.role-pelaku {
    background: #1E7A4318;
    color: #1E7A43;
    border-color: #1E7A4344;
}

.action-btn {
    font-size:13px;
    padding: 4px 10px;
    border-radius: 4px;
    cursor: pointer;
    border: 1px solid;
    margin-right: 4px;
    white-space: nowrap;
}

.btn-edit {
    background: #1459A815;
    color: #1459A8;
    border-color: #1459A844;
}

.btn-reset {
    background: #8A500015;
    color: #8A5000;
    border-color: #8A500044;
}

.btn-del {
    background: #B92B1A15;
    color: #B92B1A;
    border-color: #B92B1A44;
}

.form-ctrl {
    width: 100%;
    background: #F4F7F8;
    border: 1px solid #C6D2D9;
    border-radius: 6px;
    padding: 9px 14px;
    font-size:14px;
    color: #10263B;
    outline: none;
}

.form-ctrl:focus {
    border-color: #1459A844;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="users-wrap">

    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;
              margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-size:16px;font-weight:500;color:#10263B;">
                User Management
            </div>
            <div style="font-size:14px;color:#40566A;margin-top:4px;">
                Kelola akun dan role user
            </div>
        </div>
        <button onclick="openAddModal()" style="background:#1459A818;border:1px solid #1459A855;color:#1459A8;
                   font-size:14px;padding:8px 16px;border-radius:6px;cursor:pointer;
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
        <div style="background:#FFFFFF;border:1px solid #C6D2D9;border-radius:8px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#1459A8;"><?= $total ?></div>
            <div style="font-size:13px;color:#40566A;margin-top:2px;">TOTAL USER</div>
        </div>
        <div style="background:#FFFFFF;border:1px solid #7A3FB044;border-radius:8px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#7A3FB0;"><?= $superadmin ?></div>
            <div style="font-size:13px;color:#40566A;margin-top:2px;">SUPERADMIN</div>
        </div>
        <div style="background:#FFFFFF;border:1px solid #1459A844;border-radius:8px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#1459A8;"><?= $admin ?></div>
            <div style="font-size:13px;color:#40566A;margin-top:2px;">ADMIN</div>
        </div>
        <div style="background:#FFFFFF;border:1px solid #1E7A4344;border-radius:8px;
                padding:14px;text-align:center;">
            <div style="font-size:22px;font-weight:600;color:#1E7A43;"><?= $pelaku ?></div>
            <div style="font-size:13px;color:#40566A;margin-top:2px;">PELAKU</div>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#FFFFFF;border:1px solid #C6D2D9;
              border-radius:8px;overflow:hidden;">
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
                    <td colspan="6" style="text-align:center;padding:40px;color:#40566A;">
                        Belum ada user
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($users as $i => $user): ?>
                <tr>
                    <td style="color:#40566A;"><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:30px;height:30px;border-radius:50%;
                            background:#1459A822;border:1px solid #1459A844;
                            display:flex;align-items:center;justify-content:center;
                            font-size:14px;color:#1459A8;font-weight:600;flex-shrink:0;">
                                <?= esc(mb_strtoupper(mb_substr($user['name'], 0, 2))) ?>
                            </div>
                            <span style="color:#10263B;"><?= esc($user['name']) ?></span>
                            <?php if ($user['id'] == session()->get('user_id')): ?>
                            <span style="font-size:13px;color:#40566A;">(you)</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= esc($user['email']) ?></td>
                    <td>
                        <span class="role-badge role-<?= $user['role'] ?>">
                            <?= strtoupper($user['role']) ?>
                        </span>
                    </td>
                    <td style="color:#40566A;white-space:nowrap;">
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
                        <span style="font-size:14px;color:#40566A;">—</span>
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
<div id="modalAdd" style="display:none;position:fixed;inset:0;background:#10263Baa;
                           z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#FFFFFF;border:1px solid #C6D2D9;border-radius:12px;
              padding:24px;width:100%;max-width:440px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#10263B;">Tambah User Baru</div>
            <div onclick="closeAddModal()" style="color:#40566A;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <form action="/users/store" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">NAMA LENGKAP *</label>
                <input type="text" name="name" class="form-ctrl" placeholder="Nama lengkap" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">EMAIL *</label>
                <input type="email" name="email" class="form-ctrl" placeholder="email@tracksys.com" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">PASSWORD *</label>
                <input type="password" name="password" class="form-ctrl" placeholder="Min. 6 karakter" required
                    minlength="6">
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">ROLE *</label>
                <select name="role" class="form-ctrl" required>
                    <option value="">— Pilih Role —</option>
                    <option value="superadmin">Superadmin</option>
                    <option value="admin">Admin</option>
                    <option value="pelaku">Pelaku</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeAddModal()" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:transparent;border:1px solid #C6D2D9;
                       color:#40566A;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:#1459A818;border:1px solid #1459A855;
                       color:#1459A8;cursor:pointer;">
                    <i class="fa fa-user-plus me-1"></i> Tambah
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL EDIT ── -->
<div id="modalEdit" style="display:none;position:fixed;inset:0;background:#10263Baa;
                            z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#FFFFFF;border:1px solid #C6D2D9;border-radius:12px;
              padding:24px;width:100%;max-width:440px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#10263B;">Edit User</div>
            <div onclick="closeEditModal()" style="color:#40566A;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <form id="editForm" action="" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">NAMA LENGKAP *</label>
                <input type="text" id="editName" name="name" class="form-ctrl" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">EMAIL *</label>
                <input type="email" id="editEmail" name="email" class="form-ctrl" required>
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">ROLE *</label>
                <select id="editRole" name="role" class="form-ctrl" required>
                    <option value="superadmin">Superadmin</option>
                    <option value="admin">Admin</option>
                    <option value="pelaku">Pelaku</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeEditModal()" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:transparent;border:1px solid #C6D2D9;
                       color:#40566A;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:#1459A818;border:1px solid #1459A855;
                       color:#1459A8;cursor:pointer;">
                    <i class="fa fa-floppy-disk me-1"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL RESET PASSWORD ── -->
<div id="modalReset" style="display:none;position:fixed;inset:0;background:#10263Baa;
                             z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#FFFFFF;border:1px solid #C6D2D9;border-radius:12px;
              padding:24px;width:100%;max-width:400px;margin:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;
                margin-bottom:20px;">
            <div style="font-size:15px;font-weight:500;color:#10263B;">Reset Password</div>
            <div onclick="closeResetModal()" style="color:#40566A;cursor:pointer;font-size:18px;">&times;</div>
        </div>
        <div id="resetUserName" style="font-size:14px;color:#40566A;margin-bottom:16px;"></div>
        <form id="resetForm" action="" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom:20px;">
                <label style="font-size:14px;color:#40566A;
                      display:block;margin-bottom:6px;">PASSWORD BARU *</label>
                <input type="password" name="new_password" id="newPassword" class="form-ctrl"
                    placeholder="Min. 6 karakter" required minlength="6">
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeResetModal()" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:transparent;border:1px solid #C6D2D9;
                       color:#40566A;cursor:pointer;">Batal</button>
                <button type="submit" style="flex:1;padding:9px;border-radius:6px;font-size:14px;
                       background:#8A500018;border:1px solid #8A500055;
                       color:#8A5000;cursor:pointer;">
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
        html: 'User <strong style="color:#1459A8">' + escHtml(name) +
            '</strong> akan dihapus permanen.',
        icon: 'warning',
        background: '#FFFFFF',
        color: '#10263B',
        showCancelButton: true,
        confirmButtonColor: '#B92B1A',
        cancelButtonColor: '#40566A',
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