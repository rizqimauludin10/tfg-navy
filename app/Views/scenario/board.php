<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($scenario['name']) ?> | TFG</title>
    <link href="/assets/lib/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="/assets/lib/toastr.min.css" rel="stylesheet">
    <link href="/assets/app/fonts.css" rel="stylesheet">
    <link href="/assets/app/board.css?v=6" rel="stylesheet">
</head>

<body class="mode-<?= $mode ?>">
    <script>
    try { document.documentElement.classList.toggle('dark', localStorage.getItem('tfg_gelap') === '1'); } catch (e) {}
    </script>

    <?php if ($mode === 'susun'): ?>
    <header class="top">
        <a href="/scenarios" class="btn dark" aria-label="Kembali ke daftar skenario"><i class="fa fa-arrow-left"></i></a>
        <input id="scenarioName" class="title-input" maxlength="150" aria-label="Nama skenario" value="<?= esc($scenario['name'], 'attr') ?>">
        <span id="saveState" class="save-state" role="status">Memuat</span>
        <button id="btnUndo" class="btn dark" disabled title="Ctrl+Z">Urungkan</button>
        <button id="btnRedo" class="btn dark" disabled title="Ctrl+Y">Ulangi</button>
        <button id="btnTheme" class="btn dark">Redupkan peta</button>
        <button id="btnPresent" class="btn light">Buka paparan</button>
    </header>
    <?php endif; ?>

    <div class="middle">
        <?php if ($mode === 'susun'): ?>
        <aside class="units">
            <div id="unitGroups" class="groups"></div>
            <button id="btnNewUnit" class="btn full"><i class="fa fa-plus"></i> Unit baru</button>
            <section id="unitInfo" class="unit-info"></section>
        </aside>
        <?php endif; ?>

        <main id="stage" class="stage">
            <?php if ($map['map_type'] === 'google'): ?>
            <div id="gmap" class="gmap"></div>
            <?php else: ?>
            <img id="mapImage" class="map-image" alt="Peta <?= esc($map['name'], 'attr') ?>" draggable="false">
            <?php endif; ?>
            <svg id="overlay" class="overlay" aria-hidden="true"></svg>
            <div id="unitLayer" class="unit-layer"></div>

            <?php if ($mode === 'susun'): ?>
            <div id="cursorPos" class="cursor-pos"></div>
            <div class="tools">
                <div class="tool-row" role="toolbar" aria-label="Alat">
                    <button data-tool="geser">Geser</button>
                    <button data-tool="rute">Rute</button>
                    <button data-tool="rekam">Rekam</button>
                    <button data-tool="gambar">Gambar</button>
                    <button data-tool="ukur">Ukur</button>
                </div>
                <div id="toolOptions" class="tool-options"></div>
                <div id="toolHint" class="tool-hint"></div>
            </div>
            <?php endif; ?>

            <?php if ($map['map_type'] !== 'google'): ?>
            <div class="zoom">
                <button id="zoomIn" aria-label="Perbesar">+</button>
                <button id="zoomOut" aria-label="Perkecil">−</button>
                <button id="zoomFit" aria-label="Tampilkan seluruh peta"><i class="fa fa-expand"></i></button>
            </div>
            <?php endif; ?>

            <?php if ($mode === 'paparan'): ?>
            <section id="caption" class="caption">
                <div id="capTime" class="cap-time"></div>
                <h1 id="capName"></h1>
                <p id="capNote"></p>
                <div class="cap-controls">
                    <span class="leader">
                        <button id="capPrev" class="btn dark">Mundur</button>
                        <button id="capNext" class="btn light">Lanjut</button>
                        <button id="capPlay" class="btn dark">Putar semua</button>
                    </span>
                    <span id="capCount" class="cap-count"></span>
                </div>
            </section>
            <div class="cap-side">
                <button id="capHide">Sembunyikan teks</button>
                <button id="btnTheme">Redupkan peta</button>
                <button id="capFull">Layar penuh</button>
                <button id="capClose">Tutup</button>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <?php if ($mode === 'susun'): ?>
    <section class="timeline" aria-label="Garis waktu fase">
        <div class="phase-row">
            <button id="btnPlay" class="btn play">Putar</button>
            <div id="phaseList" class="phase-list"></div>
            <button id="btnAddPhase" class="btn add">Simpan sebagai fase baru</button>
        </div>
        <div class="phase-fields">
            <label class="f-name">Nama fase<input id="fName" maxlength="100"></label>
            <label class="f-day">Hari ke- (H = 0)<input id="fDay" type="number" min="-300" max="300" step="1"></label>
            <label class="f-clock">Jam<input id="fClock" type="time"></label>
            <label class="f-note">Catatan untuk paparan<input id="fNote" maxlength="1000"></label>
            <label class="f-speed">Kecepatan putar
                <select id="fSpeed">
                    <option value="5000">Lambat</option>
                    <option value="2500" selected>Sedang</option>
                    <option value="1200">Cepat</option>
                </select>
            </label>
            <span class="f-buttons">
                <button id="btnLeft" class="btn" aria-label="Pindahkan fase ke kiri"><i class="fa fa-arrow-left"></i></button>
                <button id="btnRight" class="btn" aria-label="Pindahkan fase ke kanan"><i class="fa fa-arrow-right"></i></button>
                <button id="btnDelPhase" class="btn">Hapus fase</button>
            </span>
        </div>
    </section>
    <?php endif; ?>

    <?= $this->include('layouts/_core') ?>
    <script>
    window.BOARD = <?= js_value([
        'id'      => (int) $scenario['id'],
        'mode'    => $mode,
        'canEdit' => $canEdit,
        'map'     => [
            'id'       => (int) $map['id'],
            'google'   => $map['map_type'] === 'google',
            'image'    => $map['image_path'],
            'key'      => $map['gmap_api_key'],
            'lat'      => (float) $map['gmap_lat'],
            'lng'      => (float) $map['gmap_lng'],
            'zoom'     => (int) $map['gmap_zoom'],
            'width_nm' => $map['width_nm'] !== null ? (float) $map['width_nm'] : null,
        ],
    ]) ?>;
    initSocket();
    </script>
    <script src="/assets/app/board.js?v=6"></script>
</body>

</html>
