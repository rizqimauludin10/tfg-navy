<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div style="flex:1;overflow-y:auto;padding:24px;background:#E9EFF1;">

    <!-- Header -->
    <div style="margin-bottom:24px;">
        <div style="font-size:16px;font-weight:500;color:#10263B;">
            Map Settings
        </div>
        <div style="font-size:14px;color:#40566A;margin-top:4px;">
            Kelola peta operasi — Custom atau Google Maps
        </div>
    </div>

    <!-- Tab selector -->
    <div style="display:flex;gap:8px;margin-bottom:20px;">
        <div id="tabCustom" onclick="switchTab('custom')" style="padding:8px 20px;border-radius:6px;font-size:14px;
                cursor:pointer;transition:all 0.2s;
                background:#1459A818;border:1px solid #1459A855;color:#1459A8;">
            <i class="fa fa-image me-2"></i>CUSTOM MAP
        </div>
        <div id="tabGoogle" onclick="switchTab('google')" style="padding:8px 20px;border-radius:6px;font-size:14px;
                cursor:pointer;transition:all 0.2s;
                background:transparent;border:1px solid #C6D2D9;color:#40566A;">
            <i class="fa fa-map me-2"></i>GOOGLE MAPS
        </div>
    </div>

    <!-- Custom Map Panel -->
    <div id="panelCustom">
        <div style="background:#FFFFFF;border:1px solid #C6D2D9;
                border-radius:10px;padding:20px;margin-bottom:24px;max-width:600px;">
            <div style="font-size:14px;color:#40566A;margin-bottom:16px;">
                UPLOAD PETA CUSTOM
            </div>
            <form action="/map-settings/upload" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div style="margin-bottom:14px;">
                    <label style="font-size:14px;color:#40566A;
                        display:block;margin-bottom:6px;">NAMA PETA</label>
                    <input type="text" name="map_name" placeholder="cth: Peta Operasi Zona Alpha" style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                        border-radius:6px;padding:9px 14px;font-size:14px;
                        color:#10263B;outline:none;">
                </div>
                <div style="margin-bottom:18px;">
                    <label style="font-size:14px;color:#40566A;
                        display:block;margin-bottom:6px;">FILE PETA (PNG/JPG)</label>
                    <div style="border:0.5px dashed #C6D2D9;border-radius:6px;
                      padding:20px;text-align:center;cursor:pointer;" id="dropArea">
                        <i class="fa fa-cloud-arrow-up"
                            style="font-size:24px;color:#40566A;margin-bottom:8px;display:block;"></i>
                        <div style="font-size:14px;color:#40566A;">Klik atau drag file ke sini</div>
                        <div style="font-size:13px;color:#40566A;margin-top:4px;">
                            Rekomendasi: 1920×1080px, max 5MB
                        </div>
                        <input type="file" name="map_image" id="mapFile" accept=".jpg,.jpeg,.png" style="display:none;"
                            required>
                    </div>
                    <div style="font-size:14px;color:#1459A8;margin-top:6px;display:none;" id="fileName"></div>
                </div>
                <button type="submit" style="background:#1459A818;border:1px solid #1459A855;
                       color:#1459A8;font-size:14px;padding:9px 20px;
                       border-radius:6px;cursor:pointer;">
                    <i class="fa fa-upload me-2"></i>UPLOAD PETA
                </button>
            </form>
        </div>
    </div>

    <!-- Google Maps Panel -->
    <div id="panelGoogle" style="display:none;">
        <div style="background:#FFFFFF;border:1px solid #C6D2D9;
                border-radius:10px;padding:20px;margin-bottom:24px;max-width:600px;">
            <div style="font-size:14px;color:#40566A;margin-bottom:16px;">
                KONFIGURASI GOOGLE MAPS
            </div>
            <form action="/map-settings/save-google" method="POST">
                <?= csrf_field() ?>

                <div style="margin-bottom:14px;">
                    <label style="font-size:14px;color:#40566A;
                        display:block;margin-bottom:6px;">NAMA KONFIGURASI</label>
                    <input type="text" name="gmap_name" placeholder="cth: Google Maps Operasi Alpha" style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                        border-radius:6px;padding:9px 14px;font-size:14px;
                        color:#10263B;outline:none;">
                </div>

                <div style="margin-bottom:14px;">
                    <label style="font-size:14px;color:#40566A;
                        display:block;margin-bottom:6px;">GOOGLE MAPS API KEY *</label>
                    <input type="text" name="gmap_api_key" placeholder="AIzaSy..." style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                        border-radius:6px;padding:9px 14px;font-size:14px;
                        color:#10263B;outline:none;font-family:monospace;" required>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:18px;">
                    <div>
                        <label style="font-size:14px;color:#40566A;
                          display:block;margin-bottom:6px;">LATITUDE *</label>
                        <input type="number" name="gmap_lat" step="any" placeholder="-2.5489" style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                          border-radius:6px;padding:9px 14px;font-size:14px;
                          color:#10263B;outline:none;" required>
                    </div>
                    <div>
                        <label style="font-size:14px;color:#40566A;
                          display:block;margin-bottom:6px;">LONGITUDE *</label>
                        <input type="number" name="gmap_lng" step="any" placeholder="118.0149" style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                          border-radius:6px;padding:9px 14px;font-size:14px;
                          color:#10263B;outline:none;" required>
                    </div>
                    <div>
                        <label style="font-size:14px;color:#40566A;
                          display:block;margin-bottom:6px;">ZOOM LEVEL</label>
                        <input type="number" name="gmap_zoom" min="1" max="20" placeholder="10" value="10" style="width:100%;background:#F4F7F8;border:1px solid #C6D2D9;
                          border-radius:6px;padding:9px 14px;font-size:14px;
                          color:#10263B;outline:none;">
                    </div>
                </div>

                <!-- Preview koordinat -->
                <div style="background:#F4F7F8;border:1px solid #C6D2D9;border-radius:6px;
                    padding:10px 14px;margin-bottom:16px;font-size:14px;color:#40566A;">
                    <i class="fa fa-circle-info me-2"></i>
                    Koordinat pusat Indonesia: Lat <strong style="color:#1459A8;">-2.5489</strong>,
                    Lng <strong style="color:#1459A8;">118.0149</strong>, Zoom <strong style="color:#1459A8;">5</strong>
                </div>

                <button type="submit" style="background:#1459A818;border:1px solid #1459A855;
                       color:#1459A8;font-size:14px;padding:9px 20px;
                       border-radius:6px;cursor:pointer;">
                    <i class="fa fa-floppy-disk me-2"></i>SIMPAN KONFIGURASI
                </button>
            </form>
        </div>
    </div>

    <!-- Daftar Semua Peta -->
    <div style="max-width:600px;">
        <div style="font-size:14px;color:#40566A;margin-bottom:12px;">
            DAFTAR PETA
        </div>

        <?php if (empty($maps)): ?>
        <div style="background:#FFFFFF;border:1px solid #C6D2D9;border-radius:8px;
                  padding:20px;text-align:center;color:#40566A;font-size:14px;">
            Belum ada peta
        </div>
        <?php else: ?>
        <?php foreach ($maps as $map): ?>
        <div style="background:#FFFFFF;
                  border:1px solid <?= $map['is_active'] ? '#1459A844' : '#C6D2D9' ?>;
                  border-radius:8px;padding:14px 16px;margin-bottom:8px;
                  display:flex;align-items:center;gap:14px;">

            <!-- Icon/Preview -->
            <div style="width:80px;height:50px;border-radius:5px;
                    border:1px solid #C6D2D9;flex-shrink:0;overflow:hidden;
                    background:#F4F7F8;display:flex;align-items:center;
                    justify-content:center;">
                <?php if ($map['map_type'] === 'custom' && $map['image_path']): ?>
                <img src="/<?= esc($map['image_path'], 'attr') ?>" alt="map" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                <i class="fa fa-map" style="font-size:20px;color:#40566A;"></i>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                    <div style="font-size:15px;color:#10263B;white-space:nowrap;
                        overflow:hidden;text-overflow:ellipsis;">
                        <?= esc($map['name']) ?>
                    </div>
                    <!-- Badge type -->
                    <span style="font-size:13px;padding:1px 8px;border-radius:10px;
                         white-space:nowrap;flex-shrink:0;
                         <?= $map['map_type'] === 'google'
                           ? 'background:#1E7A4318;color:#1E7A43;border:1px solid #1E7A4344;'
                           : 'background:#1459A818;color:#1459A8;border:1px solid #1459A844;' ?>">
                        <?= $map['map_type'] === 'google' ? 'GOOGLE MAPS' : 'CUSTOM' ?>
                    </span>
                </div>

                <?php if ($map['map_type'] === 'google'): ?>
                <div style="font-size:13px;color:#40566A;">
                    Center: <?= $map['gmap_lat'] ?>, <?= $map['gmap_lng'] ?>
                    &nbsp;|&nbsp; Zoom: <?= $map['gmap_zoom'] ?>
                </div>
                <?php else: ?>
                <div style="font-size:13px;color:#40566A;">
                    Upload: <?= date('d M Y H:i', strtotime($map['created_at'])) ?>
                </div>
                <?php endif; ?>

                <?php if ($map['is_active']): ?>
                <span style="font-size:13px;background:#1459A818;color:#1459A8;
                         border:1px solid #1459A844;border-radius:10px;
                         padding:1px 8px;margin-top:4px;display:inline-block;">
                    AKTIF
                </span>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <?php if (!$map['is_active']): ?>
                <a href="#" onclick="postTo('/map-settings/set-active/<?= $map['id'] ?>');return false;" style="font-size:13px;padding:5px 10px;border-radius:5px;
                    background:#1459A818;color:#1459A8;
                    border:1px solid #1459A844;text-decoration:none;">
                    Set Aktif
                </a>
                <?php endif; ?>
                <a href="#" onclick="if (confirm('Hapus peta ini?')) postTo('/map-settings/delete/<?= $map['id'] ?>');return false;" style="font-size:13px;padding:5px 10px;border-radius:5px;
                    background:#B92B1A18;color:#B92B1A;
                    border:1px solid #B92B1A44;text-decoration:none;">
                    Hapus
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function switchTab(tab) {
    const isCustom = tab === 'custom';

    document.getElementById('panelCustom').style.display = isCustom ? 'block' : 'none';
    document.getElementById('panelGoogle').style.display = isCustom ? 'none' : 'block';

    document.getElementById('tabCustom').style.background =
        isCustom ? '#1459A818' : 'transparent';
    document.getElementById('tabCustom').style.borderColor =
        isCustom ? '#1459A855' : '#C6D2D9';
    document.getElementById('tabCustom').style.color =
        isCustom ? '#1459A8' : '#40566A';

    document.getElementById('tabGoogle').style.background =
        isCustom ? 'transparent' : '#1459A818';
    document.getElementById('tabGoogle').style.borderColor =
        isCustom ? '#C6D2D9' : '#1459A855';
    document.getElementById('tabGoogle').style.color =
        isCustom ? '#40566A' : '#1459A8';
}

// Drag & drop
const dropArea = document.getElementById('dropArea');
const mapFile = document.getElementById('mapFile');
const fileName = document.getElementById('fileName');

dropArea.addEventListener('click', () => mapFile.click());
dropArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropArea.style.borderColor = '#1459A855';
});
dropArea.addEventListener('dragleave', () => {
    dropArea.style.borderColor = '#C6D2D9';
});
dropArea.addEventListener('drop', (e) => {
    e.preventDefault();
    dropArea.style.borderColor = '#C6D2D9';
    if (e.dataTransfer.files[0]) {
        mapFile.files = e.dataTransfer.files;
        showFileName(e.dataTransfer.files[0].name);
    }
});
mapFile.addEventListener('change', () => {
    if (mapFile.files[0]) showFileName(mapFile.files[0].name);
});

function showFileName(name) {
    fileName.style.display = 'block';
    fileName.textContent = '✓ ' + name;
}

// Auto switch tab berdasarkan peta aktif
<?php if ($active && $active['map_type'] === 'google'): ?>
switchTab('google');
<?php endif; ?>
</script>
<?= $this->endSection() ?>