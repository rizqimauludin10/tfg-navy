<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TFG — 404 Not Found</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background: #0a0e1a;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Segoe UI', sans-serif;
        overflow: hidden;
    }

    /* Animated grid */
    .bg-grid {
        position: fixed;
        inset: 0;
        background-image:
            linear-gradient(#0e2035 1px, transparent 1px),
            linear-gradient(90deg, #0e2035 1px, transparent 1px);
        background-size: 50px 50px;
        animation: gridMove 20s linear infinite;
        opacity: 0.4;
        z-index: 0;
    }

    @keyframes gridMove {
        0% {
            background-position: 0 0;
        }

        100% {
            background-position: 50px 50px;
        }
    }

    /* Glow orbs */
    .orb {
        position: fixed;
        border-radius: 50%;
        filter: blur(80px);
        opacity: 0.05;
        pointer-events: none;
        z-index: 0;
    }

    .orb-1 {
        width: 500px;
        height: 500px;
        background: #00cfff;
        top: -150px;
        left: -150px;
    }

    .orb-2 {
        width: 400px;
        height: 400px;
        background: #ff4455;
        bottom: -100px;
        right: -100px;
    }

    /* Scanline */
    @keyframes scanline {
        0% {
            top: -5%;
        }

        100% {
            top: 105%;
        }
    }

    .scanline {
        position: fixed;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, transparent, #00cfff11, transparent);
        animation: scanline 6s linear infinite;
        z-index: 1;
        pointer-events: none;
    }

    /* Main content */
    .container {
        position: relative;
        z-index: 2;
        text-align: center;
        padding: 40px 20px;
    }

    /* Logo */
    .logo {
        font-size: 13px;
        color: #00cfff;
        letter-spacing: 4px;
        margin-bottom: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .logo-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #00cfff18;
        border: 0.5px solid #00cfff44;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* 404 number */
    .error-code {
        font-size: 120px;
        font-weight: 700;
        color: transparent;
        -webkit-text-stroke: 1px #00cfff33;
        letter-spacing: 10px;
        line-height: 1;
        position: relative;
        margin-bottom: 8px;
    }

    .error-code::before {
        content: '404';
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        color: #00cfff;
        -webkit-text-stroke: 0;
        opacity: 0.08;
        filter: blur(20px);
    }

    .error-code span {
        position: relative;
        z-index: 1;
    }

    /* Glitch animation */
    @keyframes glitch {
        0% {
            clip-path: inset(0 0 95% 0);
            transform: translate(-3px, 0);
        }

        10% {
            clip-path: inset(40% 0 50% 0);
            transform: translate(3px, 0);
        }

        20% {
            clip-path: inset(80% 0 5% 0);
            transform: translate(-3px, 0);
        }

        30% {
            clip-path: inset(10% 0 80% 0);
            transform: translate(0, 0);
        }

        40% {
            clip-path: inset(60% 0 30% 0);
            transform: translate(3px, 0);
        }

        50% {
            clip-path: inset(0 0 0 0);
            transform: translate(0, 0);
        }

        100% {
            clip-path: inset(0 0 0 0);
            transform: translate(0, 0);
        }
    }

    .glitch {
        position: relative;
    }

    .glitch::after {
        content: '404';
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        color: #ff4455;
        -webkit-text-stroke: 1px #ff445533;
        animation: glitch 4s infinite;
        opacity: 0.4;
    }

    /* Status line */
    .status-line {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-bottom: 32px;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ff4455;
        animation: blink 1s infinite;
    }

    @keyframes blink {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.2;
        }
    }

    .status-text {
        font-size: 11px;
        color: #ff6070;
        letter-spacing: 3px;
    }

    /* Message */
    .error-title {
        font-size: 18px;
        font-weight: 500;
        color: #c0d8f0;
        letter-spacing: 2px;
        margin-bottom: 10px;
    }

    .error-desc {
        font-size: 12px;
        color: #3a5070;
        letter-spacing: 1px;
        margin-bottom: 40px;
        line-height: 1.8;
    }

    /* Terminal box */
    .terminal {
        background: #0d1220;
        border: 0.5px solid #1e2d4a;
        border-radius: 10px;
        padding: 16px 20px;
        max-width: 420px;
        margin: 0 auto 40px;
        text-align: left;
        position: relative;
        overflow: hidden;
    }

    .terminal::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, #00cfff33, transparent);
    }

    .terminal-header {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 0.5px solid #1e2d4a;
    }

    .t-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .terminal-title {
        font-size: 10px;
        color: #2a4060;
        letter-spacing: 2px;
        margin-left: 4px;
    }

    .terminal-line {
        font-size: 11px;
        font-family: monospace;
        margin-bottom: 6px;
        display: flex;
        gap: 8px;
    }

    .t-prompt {
        color: #00cfff;
    }

    .t-cmd {
        color: #7090b0;
    }

    .t-error {
        color: #ff6070;
    }

    .t-info {
        color: #3a5070;
    }

    /* Cursor blink */
    @keyframes cursor {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0;
        }
    }

    .cursor {
        display: inline-block;
        width: 7px;
        height: 12px;
        background: #00cfff;
        animation: cursor 1s infinite;
        vertical-align: middle;
        margin-left: 2px;
    }

    /* Buttons */
    .btn-group {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 24px;
        border-radius: 7px;
        font-size: 12px;
        letter-spacing: 1px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s;
    }

    .btn-primary {
        background: #00cfff18;
        border: 0.5px solid #00cfff55;
        color: #00cfff;
    }

    .btn-primary:hover {
        background: #00cfff28;
        box-shadow: 0 0 20px #00cfff18;
    }

    .btn-secondary {
        background: transparent;
        border: 0.5px solid #1e2d4a;
        color: #3a5070;
    }

    .btn-secondary:hover {
        border-color: #3a5070;
        color: #7090b0;
    }

    /* Footer */
    .footer {
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 10px;
        color: #1a2a40;
        letter-spacing: 2px;
        white-space: nowrap;
        z-index: 2;
    }
    </style>
</head>

<body>
    <div class="bg-grid"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="scanline"></div>

    <div class="container">

        <!-- Logo -->
        <div class="logo">
            <div class="logo-icon">
                <i class="fa fa-map-location-dot" style="font-size:14px;color:#00cfff;"></i>
            </div>
            TACTICAL FLOOR GAME
        </div>

        <!-- 404 -->
        <div class="error-code glitch">
            <span>404</span>
        </div>

        <!-- Status -->
        <div class="status-line">
            <div class="status-dot"></div>
            <span class="status-text">SIGNAL LOST — PAGE NOT FOUND</span>
        </div>

        <!-- Title & desc -->
        <div class="error-title">KOORDINAT TIDAK DITEMUKAN</div>
        <div class="error-desc">
            Halaman yang Anda cari tidak ada atau telah dipindahkan.<br>
            Periksa kembali URL atau kembali ke dashboard.
        </div>

        <!-- Terminal -->
        <div class="terminal">
            <div class="terminal-header">
                <div class="t-dot" style="background:#ff4455;"></div>
                <div class="t-dot" style="background:#f59e0b;"></div>
                <div class="t-dot" style="background:#22c55e;"></div>
                <span class="terminal-title">SYSTEM LOG</span>
            </div>
            <div class="terminal-line">
                <span class="t-prompt">TFG &gt;</span>
                <span class="t-cmd">GET
                    <?= isset($_SERVER['REQUEST_URI']) ? esc($_SERVER['REQUEST_URI']) : '/unknown' ?></span>
            </div>
            <div class="terminal-line">
                <span class="t-prompt">TFG &gt;</span>
                <span class="t-error">ERROR 404 — Resource not found</span>
            </div>
            <div class="terminal-line">
                <span class="t-prompt">TFG &gt;</span>
                <span class="t-info">Redirecting to safe zone...</span>
            </div>
            <div class="terminal-line">
                <span class="t-prompt">TFG &gt;</span>
                <span class="t-cmd">
                    <div class="cursor"></div>
                </span>
            </div>
        </div>

        <!-- Buttons -->
        <div class="btn-group">
            <a href="/dashboard" class="btn btn-primary">
                <i class="fa fa-map" style="font-size:11px;"></i>
                KEMBALI KE DASHBOARD
            </a>
            <a href="javascript:history.back()" class="btn btn-secondary">
                <i class="fa fa-arrow-left" style="font-size:11px;"></i>
                HALAMAN SEBELUMNYA
            </a>
        </div>

    </div>

    <div class="footer">
        TFG v1.0 &nbsp;•&nbsp; ERROR CODE 404 &nbsp;•&nbsp; <?= date('Y') ?>
    </div>

    <script>
    // Auto redirect ke dashboard setelah 30 detik
    let countdown = 30;
    const timer = setInterval(() => {
        countdown--;
        if (countdown <= 0) {
            clearInterval(timer);
            window.location.href = '/dashboard';
        }
    }, 1000);
    </script>
</body>

</html>