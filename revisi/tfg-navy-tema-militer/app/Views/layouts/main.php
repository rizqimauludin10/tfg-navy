<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TFG — <?= $title ?? 'Dashboard' ?></title>

    <!-- Bootstrap 5 -->
    <link href="/assets/lib/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="/assets/lib/fontawesome/css/all.min.css" rel="stylesheet">
    <!-- Toastr -->
    <link href="/assets/lib/toastr.min.css" rel="stylesheet">
    <link href="/assets/app/fonts.css" rel="stylesheet">

    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background: #18242E;
        font-family: 'Barlow', 'Segoe UI', sans-serif;
        font-size:15px;
        color: #EDF2F5;
        height: 100vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    /* ── TOPBAR ── */
    .topbar {
        height: 50px;
        background: #22313D;
        border-bottom: 1px solid #3D5262;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 14px;
        flex-shrink: 0;
        z-index: 100;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .topbar-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .brand-text {
        font-size:15px;
        font-weight: 600;
        color: #F2B233;
        
    }

    .brand-sep {
        width: 0.5px;
        height: 18px;
        background: #3D5262;
    }

    .page-title {
        font-size:14px;
        color: #A9BBC7;
        
    }

    .status-pill {
        display: flex;
        align-items: center;
        gap: 5px;
        background: #18242E;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 3px 10px;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #6FCB8B;
        animation: blink 2s infinite;
    }

    .status-dot.off {
        background: #FF8A78;
        animation: none;
    }

    @keyframes blink {

        0%,
        100% {
            opacity: 1
        }

        50% {
            opacity: 0.3
        }
    }

    .status-text {
        font-size:13px;
        color: #6FCB8B;
        
    }

    .toggle-btn {
        width: 30px;
        height: 30px;
        border-radius: 3px;
        background: #18242E;
        border: 1px solid #3D5262;
        color: #A9BBC7;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        flex-shrink: 0;
    }

    .toggle-btn:hover {
        color: #F2B233;
        border-color: #F2B23344;
    }

    .toggle-btn.active {
        color: #F2B233;
        border-color: #F2B23355;
        background: #3A3F3A;
    }

    .btn-add-unit {
        background: #F2B23318;
        border: 1px solid #F2B23355;
        color: #F2B233;
        font-size:14px;
        padding: 5px 12px;
        border-radius: 3px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: background 0.2s;
        white-space: nowrap;
    }

    .btn-add-unit:hover {
        background: #F2B23328;
    }

    .user-chip {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #18242E;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 3px 10px 3px 5px;
        cursor: pointer;
        position: relative;
    }

    .user-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #F2B23322;
        border: 1px solid #F2B23355;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size:13px;
        color: #F2B233;
        font-weight: 600;
    }

    .user-name {
        font-size:14px;
        color: #A9BBC7;
    }

    .user-role {
        font-size:13px;
        color: #A9BBC7;
    }

    /* User dropdown */
    .user-dropdown {
        position: absolute;
        top: 38px;
        right: 0;
        background: #22313D;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 6px;
        min-width: 150px;
        display: none;
        z-index: 999;
    }

    .user-chip:hover .user-dropdown {
        display: block;
    }

    .dropdown-item-custom {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 3px;
        font-size:14px;
        color: #A9BBC7;
        cursor: pointer;
        text-decoration: none;
    }

    .dropdown-item-custom:hover {
        background: #18242E;
        color: #EDF2F5;
    }

    .dropdown-item-custom.danger {
        color: #FF8A78;
    }

    .dropdown-item-custom.danger:hover {
        background: #FF8A7818;
    }

    /* ── BODY LAYOUT ── */
    .app-body {
        flex: 1;
        display: flex;
        overflow: hidden;
    }

    /* ── SIDEBAR ── */
    .sidebar {
        width: 220px;
        background: #22313D;
        border-right: 1px solid #3D5262;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: width 0.25s ease, opacity 0.2s ease;
        overflow: hidden;
    }

    .sidebar.collapsed {
        width: 0;
        opacity: 0;
    }

    .sidebar-logo {
        padding: 16px;
        border-bottom: 1px solid #3D5262;
        flex-shrink: 0;
    }

    .logo-main {
        font-size:15px;
        font-weight: 600;
        color: #F2B233;
        
        white-space: nowrap;
    }

    .logo-sub {
        font-size:13px;
        color: #A9BBC7;
        
        margin-top: 2px;
        white-space: nowrap;
    }

    .nav-section-label {
        font-size:13px;
        color: #A9BBC7;
        
        padding: 12px 14px 6px;
        white-space: nowrap;
    }

    .nav-link-custom {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 14px;
        color: #A9BBC7;
        cursor: pointer;
        border-radius: 0;
        font-size:14px;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s;
        border-left: 2px solid transparent;
    }

    .nav-link-custom:hover {
        background: #18242E;
        color: #A9BBC7;
    }

    .nav-link-custom.active {
        background: #3A3F3A;
        color: #F2B233;
        border-left-color: #F2B233;
    }

    .nav-link-custom i {
        width: 14px;
        text-align: center;
        font-size:14px;
    }

    /* Active units list */
    .units-list {
        flex: 1;
        overflow-y: auto;
        padding: 8px;
        border-top: 1px solid #3D5262;
    }

    .units-list::-webkit-scrollbar {
        width: 3px;
    }

    .units-list::-webkit-scrollbar-track {
        background: transparent;
    }

    .units-list::-webkit-scrollbar-thumb {
        background: #3D5262;
        border-radius: 2px;
    }

    .units-list-title {
        font-size:13px;
        color: #A9BBC7;
        
        padding: 4px 6px 8px;
        white-space: nowrap;
    }

    .unit-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 8px;
        border-radius: 3px;
        margin-bottom: 2px;
        cursor: pointer;
        transition: background 0.15s;
    }

    .unit-item:hover {
        background: #18242E;
    }

    .unit-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .unit-item-name {
        font-size:14px;
        color: #A9BBC7;
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .unit-item-badge {
        font-size:13px;
        padding: 1px 6px;
        border-radius: 3px;
        white-space: nowrap;
    }

    /* ── MAIN CONTENT ── */
    .main-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
        overflow: hidden;
    }

    /* ── RIGHT PANEL ── */
    .right-panel {
        width: 210px;
        background: #22313D;
        border-left: 1px solid #3D5262;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: width 0.25s ease, opacity 0.2s ease;
        overflow: hidden;
    }

    .right-panel.collapsed {
        width: 0;
        opacity: 0;
    }

    .panel-section {
        padding: 12px;
        border-bottom: 1px solid #3D5262;
        flex-shrink: 0;
    }

    .panel-title {
        font-size:13px;
        color: #A9BBC7;
        
        margin-bottom: 8px;
        white-space: nowrap;
    }

    .search-input {
        width: 100%;
        background: #18242E;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 6px 10px;
        font-size:14px;
        color: #A9BBC7;
        outline: none;
        transition: border-color 0.2s;
    }

    .search-input:focus {
        border-color: #F2B23344;
    }

    .search-input::placeholder {
        color: #A9BBC7;
    }

    .filter-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 8px;
    }

    .f-chip {
        font-size:13px;
        padding: 3px 9px;
        border-radius: 3px;
        cursor: pointer;
        border: 1px solid;
        white-space: nowrap;
        transition: opacity 0.15s;
    }

    .f-chip:hover {
        opacity: 0.8;
    }

    .f-chip.chip-all {
        background: #F2B23318;
        color: #F2B233;
        border-color: #F2B23344;
    }

    .f-chip.chip-custom {
        background: #18242E;
        color: #A9BBC7;
        border-color: #3D5262;
    }

    .history-scroll {
        flex: 1;
        overflow-y: auto;
        padding: 10px 12px;
    }

    .history-scroll::-webkit-scrollbar {
        width: 3px;
    }

    .history-scroll::-webkit-scrollbar-thumb {
        background: #3D5262;
        border-radius: 2px;
    }

    .history-entry {
        display: flex;
        gap: 8px;
        margin-bottom: 10px;
        align-items: flex-start;
    }

    .h-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        margin-top: 4px;
        flex-shrink: 0;
    }

    .h-content {
        flex: 1;
        min-width: 0;
    }

    .h-name {
        font-size:14px;
        color: #A9BBC7;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .h-pos {
        font-size:13px;
        color: #A9BBC7;
        font-family: monospace;
    }

    .h-time {
        font-size:13px;
        color: #A9BBC7;
        white-space: nowrap;
        padding-top: 2px;
    }

    /* ── STATS BAR ── */
    .stats-bar {
        height: 42px;
        background: #22313D;
        border-top: 1px solid #3D5262;
        display: flex;
        align-items: center;
        flex-shrink: 0;
    }

    .stat-item {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 100%;
        border-right: 1px solid #3D5262;
    }

    .stat-item:last-child {
        border-right: none;
    }

    .stat-val {
        font-size:15px;
        font-weight: 600;
        color: #F2B233;
    }

    .stat-label {
        font-size:13px;
        color: #A9BBC7;
        
    }

    /* ── CANVAS AREA ── */
    .canvas-wrap {
        flex: 1;
        position: relative;
        overflow: hidden;
        background: #18242E;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Fullscreen badge */
    .fs-badge {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: #22313DE6;
        border: 1px solid #F2B23322;
        border-radius: 3px;
        padding: 3px 14px;
        font-size:13px;
        color: #F2B23344;
        
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.3s;
        white-space: nowrap;
        z-index: 10;
    }

    .fs-badge.show {
        opacity: 1;
    }

    /* Map name badge */
    .map-badge {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: #22313DE6;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 4px 16px;
        font-size:13px;
        color: #A9BBC7;
        
        white-space: nowrap;
        z-index: 10;
        transition: opacity 0.3s;
    }

    /* Zoom controls */
    .zoom-ctrl {
        position: absolute;
        bottom: 16px;
        left: 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        z-index: 10;
    }

    .zoom-btn {
        width: 30px;
        height: 30px;
        background: #22313DE6;
        border: 1px solid #3D5262;
        border-radius: 3px;
        color: #A9BBC7;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size:16px;
        font-weight: 300;
        transition: color 0.2s;
        user-select: none;
    }

    .zoom-btn:hover {
        color: #F2B233;
        border-color: #F2B23344;
    }

    .zoom-level {
        font-size:13px;
        color: #A9BBC7;
        text-align: center;
        padding: 2px 0;
        font-family: monospace;
    }

    /* Upload hint */
    .upload-hint {
        position: absolute;
        bottom: 16px;
        right: 16px;
        background: #22313DE6;
        border: 1px solid #3D5262;
        border-radius: 3px;
        padding: 6px 12px;
        font-size:13px;
        color: #A9BBC7;
        display: flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: color 0.2s, border-color 0.2s;
        z-index: 10;
    }

    .upload-hint:hover {
        color: #F2B233;
        border-color: #F2B23344;
    }

    /* No map placeholder */
    .no-map {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
        color: #A9BBC7;
    }

    .no-map i {
        font-size:40px;
    }

    .no-map p {
        font-size:14px;
        
    }

    /* Fabric canvas */
    #mapCanvas {
        display: block;
    }

    /* Flash messages */
    .flash-error {
        background: #FF8A7818;
        border: 1px solid #FF8A7844;
        color: #FF8A78;
        font-size:14px;
        border-radius: 3px;
        padding: 8px 14px;
    }

    /* Minimum width untuk desktop */
    body {
        min-width: 1024px;
    }

    /* Topbar responsive untuk layar HD */
    @media (max-width: 1366px) {
        .brand-text {
            font-size:15px;
            
        }

        .page-title {
            display: none;
        }

        .status-text {
            display: none;
        }

        .sidebar {
            width: 200px;
        }

        .right-panel {
            width: 185px;
        }
    }

    /* Layar kecil 1280px */
    @media (max-width: 1280px) {
        .sidebar {
            width: 185px;
        }

        .right-panel {
            width: 175px;
        }

        .stat-label {
            font-size:13px;
        }

        .stat-val {
            font-size:15px;
        }
    }

    /* ── Gaya ruang kendali ── */
    body { color-scheme: dark; }
    button, input, select, textarea { font-family: inherit; }
    .topbar { background: #0F1A23; border-bottom: 3px solid #F2B233; height: 60px; }
    .topbar .brand-text { color: #FFFFFF; font: 700 28px/1 'Barlow Condensed', sans-serif; }
    .topbar .page-title { color: #EDF2F5; font: 600 20px/1 'Barlow Condensed', sans-serif; }
    .topbar .brand-sep { background: #3D5262; width: 1px; height: 26px; }
    .topbar .btn-add-unit, .topbar #btnOpenScenario { background: #F2B233 !important; border: 0 !important; border-radius: 0; color: #14202A !important; font-weight: 600; font-size: 15px !important; min-height: 38px; padding: 0 16px !important; clip-path: polygon(0 0, calc(100% - 9px) 0, 100% 9px, 100% 100%, 9px 100%, 0 calc(100% - 9px)); }
    .topbar #btnOpenScenario { background: #3D5262 !important; color: #FFFFFF !important; }
    .topbar .btn-add-unit:hover, .topbar #btnOpenScenario:hover { filter: brightness(1.12); }
    .ops-clock { display: flex; gap: 14px; font: 600 19px/1 'Barlow Condensed', sans-serif; color: #EDF2F5; font-variant-numeric: tabular-nums; white-space: nowrap; padding: 0 6px; }
    .ops-clock small { font: 500 13px/1 'Barlow', sans-serif; color: #A9BBC7; margin-left: 3px; }
    .topbar .toggle-btn, .topbar .toggle-btn.active { background: transparent; border-color: #3D5262; color: #FFFFFF; width: 38px; height: 38px; }
    .sidebar-logo { display: none; }
    .nav-link-custom { font-size: 16px; font-weight: 500; padding: 12px 14px; border-left-width: 4px; }
    .nav-link-custom.active { background: #F2B2331F; color: #FFFFFF; }
    .nav-link-custom.active i { color: #F2B233; }
    .nav-link-custom:hover { color: #FFFFFF; }
    .unit-item-name, .h-name { color: #EDF2F5; }
    .unit-dot { width: 11px; height: 11px; border-radius: 0; border: 1px solid #EDF2F5; }
    .canvas-wrap { background: #101B24; }
    /* Bingkai peta bergaris skala, seperti tepi peta laut */
    .canvas-wrap::after {
        content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 5; border: 1px solid #F2B233;
        --t: #F2B233 0 1px, transparent 1px 20px;
        background:
            repeating-linear-gradient(90deg, var(--t)) top / 100% 7px no-repeat,
            repeating-linear-gradient(90deg, var(--t)) bottom / 100% 7px no-repeat,
            repeating-linear-gradient(0deg, var(--t)) left / 7px 100% no-repeat,
            repeating-linear-gradient(0deg, var(--t)) right / 7px 100% no-repeat;
    }
    .zoom-btn { width: 40px; height: 40px; color: #FFFFFF; background: #22313D; }
    .zoom-level { background: #22313D; color: #FFFFFF; }
    body:not(:has(#canvasWrap)) .right-panel, body:not(:has(#canvasWrap)) #btnPanel { display: none; }
    .stats-bar { height: 50px; background: #0F1A23; }
    .stat-val, #statRole, #statConn { font: 700 22px/1 'Barlow Condensed', sans-serif !important; }
    .popup-key, .popup-val { font-size: 13px; }
    .f-chip, .toggle-btn { cursor: pointer; }
    .search-input::placeholder { color: #A9BBC7; }
    :focus-visible { outline: 2px solid #F2B233; outline-offset: 2px; }
    .swal2-popup { font-family: 'Barlow', sans-serif; background: #22313D !important; color: #EDF2F5 !important; border-radius: 3px !important; border-top: 3px solid #F2B233; }
    .swal2-confirm, .swal2-cancel { color: #14202A !important; font-weight: 600; }
    .unit-item-badge { max-width: 50%; overflow: hidden; text-overflow: ellipsis; }
    .unit-item-name { min-width: 82px; }
    </style>

    <?= $this->renderSection('extra_css') ?>
</head>

<body>

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="toggle-btn active" id="btnSidebar" title="Toggle Sidebar">
                <i class="fa fa-table-columns" style="font-size:14px;"></i>
            </div>
            <span class="brand-text">TFG</span>
            <div class="brand-sep"></div>
            <span class="page-title"><?= strtoupper($title ?? 'DASHBOARD') ?></span>
        </div>
        <div class="topbar-right">
            <!-- Jam lokal dan jam Zulu (UTC) -->
            <div class="ops-clock" aria-label="Jam">
                <span><span id="clockLocal">--.--.--</span><small id="clockZone">LOKAL</small></span>
                <span><span id="clockZulu">--.--</span><small>Z</small></span>
            </div>

            <!-- Realtime status -->
            <div class="status-pill">
                <div class="status-dot off" id="statusDot"></div>
                <span class="status-text" id="statusText">CONNECTING</span>
            </div>

            <!-- Add Unit (hanya admin & superadmin) -->
            <?php if (in_array(session()->get('role'), ['admin', 'superadmin'])): ?>
            <div class="btn-add-unit" id="btnAddUnit" onclick="openFromTopbar('openAddUnitModal', 'add')">
                <i class="fa fa-plus" style="font-size:13px;"></i> Add Unit
            </div>

            <!-- Tombol buka scenario di topbar (pengelola yang mengontrol, layar lain mengikuti) -->
            <div id="btnOpenScenario" onclick="window.location='/scenarios'" style="background:#C9A6F018;border:1px solid #C9A6F055;
            color:#C9A6F0;font-size:14px;padding:5px 12px;
            border-radius: 3px;cursor:pointer;
            display:flex;align-items:center;gap:6px;white-space:nowrap;">
                <i class="fa fa-film" style="font-size:13px;"></i> Skenario
            </div>
            <?php endif; ?>

            <!-- User chip -->
            <div class="user-chip">
                <div class="user-avatar">
                    <?= esc(mb_strtoupper(mb_substr(session()->get('name'), 0, 2))) ?>
                </div>
                <div>
                    <div class="user-name"><?= esc(session()->get('name')) ?></div>
                    <div class="user-role"><?= strtoupper(session()->get('role')) ?></div>
                </div>
                <div class="user-dropdown">
                    <a href="/auth/logout" class="dropdown-item-custom danger">
                        <i class="fa fa-right-from-bracket" style="font-size:14px;"></i> Logout
                    </a>
                </div>
            </div>

            <div class="toggle-btn active" id="btnPanel" title="Toggle Panel">
                <!-- <i class="fa-solid fa-sidebar-flip" style="font-size:14px;"></i> -->
                <i class="fa-solid fa-bars" style="font-size:14px;"></i>
            </div>
        </div>
    </div>

    <!-- APP BODY -->
    <div class=" app-body">

        <!-- SIDEBAR -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <div class="logo-main">TFG</div>
                <div class="logo-sub">TACTICAL FLOOR GAME</div>
            </div>

            <div style="overflow-y:auto;flex:1;display:flex;flex-direction:column;">
                <div class="nav-section-label">MENU</div>

                <a href="/dashboard" class="nav-link-custom <?= uri_string() == 'dashboard' ? 'active' : '' ?>">
                    <i class="fa fa-map"></i> Live Map
                </a>

                <?php if (in_array(session()->get('role'), ['admin', 'superadmin'])): ?>
                <a href="/unit-types"
                    class="nav-link-custom <?= str_starts_with(uri_string(), 'unit-types') ? 'active' : '' ?>">
                    <i class="fa fa-layer-group"></i> Unit Types
                </a>
                <?php endif; ?>

                <?php if (session()->get('role') === 'superadmin'): ?>
                <a href="/users" class="nav-link-custom <?= str_starts_with(uri_string(), 'users') ? 'active' : '' ?>">
                    <i class="fa fa-users"></i> Users
                </a>
                <a href="/map-settings"
                    class="nav-link-custom <?= str_starts_with(uri_string(), 'map-settings') ? 'active' : '' ?>">
                    <i class="fa fa-image"></i> Map Settings
                </a>
                <?php endif; ?>

                <a href="/scenarios"
                    class="nav-link-custom <?= str_starts_with(uri_string(), 'scenarios') ? 'active' : '' ?>">
                    <i class="fa fa-film"></i> Skenario
                </a>

                <a href="/history"
                    class="nav-link-custom <?= str_starts_with(uri_string(), 'history') ? 'active' : '' ?>">
                    <i class="fa fa-clock-rotate-left"></i> History
                </a>

                <div class="nav-section-label" style="margin-top:auto;">ACTIVE UNITS</div>
                <div class="units-list" id="sidebarUnitList">
                    <div style="font-size:14px;color:#A9BBC7;padding:6px 8px;">Loading...</div>
                </div>
            </div>
            <!-- Copyright -->
            <div style="padding:12px 16px;border-top:1px solid #3D5262;
                  flex-shrink:0;">
                <div style="font-size:13px;color:#A9BBC7;
                    white-space:nowrap;">
                    © <?= date('Y') ?> RIZQIMAULUDIN
                </div>
                <div style="font-size:13px;color:#A9BBC7;margin-top:2px;
                    white-space:nowrap;">
                    TACTICAL FLOOR GAME v1.0
                </div>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <?= $this->renderSection('content') ?>

            <!-- STATS BAR -->
            <div class="stats-bar">
                <div class="stat-item">
                    <span class="stat-val" id="statTotal">0</span>
                    <span class="stat-label">TOTAL UNITS</span>
                </div>
                <div class="stat-item" id="statDynamic">
                    <span class="stat-val">—</span>
                    <span class="stat-label">JENIS</span>
                </div>
                <div class="stat-item">
                    <span class="stat-val" id="statOnline">0</span>
                    <span class="stat-label">ONLINE</span>
                </div>
                <div class="stat-item">
                    <span class="stat-val" style="font-size:14px;" id="statRole">
                        <?= strtoupper(session()->get('role')) ?>
                    </span>
                    <span class="stat-label">ROLE</span>
                </div>
                <div class="stat-item">
                    <span class="stat-val" style="font-size:14px;" id="statConn">OFF</span>
                    <span class="stat-label">REALTIME</span>
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="right-panel" id="rightPanel">
            <div class="panel-section">
                <div class="panel-title">SEARCH & FILTER</div>
                <input type="text" class="search-input" id="searchUnit" placeholder="Search unit...">
                <div class="filter-chips" id="filterChips">
                    <span class="f-chip chip-all active" data-type="all">All</span>
                </div>
            </div>
            <div class="panel-section" style="padding-bottom:8px;">
                <div class="panel-title">POSITION HISTORY</div>
            </div>
            <div class="history-scroll" id="historyList">
                <div style="font-size:14px;color:#A9BBC7;text-align:center;padding-top:20px;">
                    No activity yet
                </div>
            </div>
        </div>

    </div><!-- end app-body -->



    <?= $this->include('layouts/_core') ?>
    <script src="/assets/lib/fabric.min.js"></script>

    <script>
    // ── Toggle Sidebar ──
    const sidebar = document.getElementById('sidebar');
    const rightPanel = document.getElementById('rightPanel');
    const btnSidebar = document.getElementById('btnSidebar');
    const btnPanel = document.getElementById('btnPanel');
    const fsBadge = document.getElementById('fsBadge');
    const mapBadge = document.getElementById('mapBadge');

    let sidebarOpen = true;
    let panelOpen = true;

    function checkFullscreen() {
        if (!sidebarOpen && !panelOpen) {
            fsBadge && fsBadge.classList.add('show');
            mapBadge && (mapBadge.style.opacity = '0');
        } else {
            fsBadge && fsBadge.classList.remove('show');
            mapBadge && (mapBadge.style.opacity = '1');
        }
    }

    btnSidebar.addEventListener('click', () => {
        sidebarOpen = !sidebarOpen;
        sidebar.classList.toggle('collapsed', !sidebarOpen);
        btnSidebar.classList.toggle('active', sidebarOpen);
        checkFullscreen();
    });

    btnPanel.addEventListener('click', () => {
        panelOpen = !panelOpen;
        rightPanel.classList.toggle('collapsed', !panelOpen);
        btnPanel.classList.toggle('active', panelOpen);
        checkFullscreen();
    });

    // ── Realtime status helper ──
    function setStatus(online) {
        const dot = document.getElementById('statusDot');
        const text = document.getElementById('statusText');
        const conn = document.getElementById('statConn');
        if (online) {
            dot.classList.remove('off');
            text.textContent = 'REALTIME';
            text.style.color = '#6FCB8B';
            conn.textContent = 'ON';
            conn.style.color = '#6FCB8B';
        } else {
            dot.classList.add('off');
            text.textContent = 'OFFLINE';
            text.style.color = '#FF8A78';
            conn.textContent = 'OFF';
            conn.style.color = '#FF8A78';
        }
    }

    // Jalankan socket saat halaman load
    initSocket();

    // Halaman selain Live Map: isi daftar unit & total di bingkai halaman
    if (!document.getElementById('canvasWrap')) {
        axios.get('/api/units').then((res) => {
            const units = res.data.units;
            document.getElementById('statTotal').textContent = units.length;
            document.getElementById('sidebarUnitList').innerHTML = units.map((u) => `
                <div class="unit-item" onclick="window.location='/dashboard'">
                  <div class="unit-dot" style="background:${{ lawan: '#B92B1A', netral: '#2F6B3C' }[u.side] || '#1459A8'};"></div>
                  <span class="unit-item-name">${escHtml(u.name)}</span>
                </div>`).join('') ||
                '<div style="font-size:14px;color:#A9BBC7;padding:8px;">Belum ada unit</div>';
        }).catch(() => {});
    }
    </script>

    <script>
    (() => {
        const zone = { '-420': 'WIB', '-480': 'WITA', '-540': 'WIT' }[new Date().getTimezoneOffset()];
        if (zone) document.getElementById('clockZone').textContent = zone;
        const p = (n) => String(n).padStart(2, '0');
        const tick = () => {
            const d = new Date();
            document.getElementById('clockLocal').textContent = [d.getHours(), d.getMinutes(), d.getSeconds()].map(p).join('.');
            document.getElementById('clockZulu').textContent = p(d.getUTCHours()) + '.' + p(d.getUTCMinutes());
        };
        tick();
        setInterval(tick, 1000);
    })();
    </script>

    <?= $this->renderSection('scripts') ?>
</body>

</html>