<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TFG — Login</title>
    <link href="/assets/lib/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/lib/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="/assets/app/fonts.css" rel="stylesheet">
    <style>
    body { background: #0F1A23; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Barlow', 'Segoe UI', sans-serif; color: #EDF2F5; }
    .login-wrap { width: 100%; max-width: 440px; padding: 24px; }
    .login-logo { margin-bottom: 20px; color: #FFFFFF; }
    .login-logo .brand { font: 700 48px/1 'Barlow Condensed', sans-serif; }
    .login-logo .sub { font-size: 18px; color: #D3DEE6; }
    .login-card { background: #22313D; border-radius: 3px; padding: 32px; }
    .login-card h5 { font-size: 20px; font-weight: 600; margin-bottom: 20px; }
    .form-label { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
    .form-control { border: 1px solid #6B8292; border-radius: 3px; font-size: 16px; padding: 10px 12px; }
    .btn-login { width: 100%; min-height: 48px; background: #F2B233; border: 0; border-radius: 3px; color: #14202A; font-size: 17px; font-weight: 600; }
    .alert-danger-custom { background: #4A2A28; color: #FFC2B8; border-radius: 3px; padding: 10px 14px; margin-bottom: 16px; }
    .login-copy { margin-top: 16px; font-size: 14px; color: #D3DEE6; }
        body { position: relative; overflow: hidden; color-scheme: dark; color: #EDF2F5; }
    .rings { position: absolute; left: 50%; top: 50%; width: 150vmax; height: 150vmax; transform: translate(-50%, -50%); }
    .login-wrap { position: relative; }
    .login-card { border-top: 3px solid #F2B233; border-radius: 0; clip-path: polygon(0 0, calc(100% - 22px) 0, 100% 22px, 100% 100%, 0 100%); }
    .form-control, .form-control:focus { background: #18242E; color: #EDF2F5; }
    .form-control:focus { border-color: #F2B233; box-shadow: none; }
    .form-control::placeholder { color: #A9BBC7; }
    .btn-login { border-radius: 0; clip-path: polygon(0 0, calc(100% - 11px) 0, 100% 11px, 100% 100%, 11px 100%, 0 calc(100% - 11px)); }
    </style>
</head>

<body>
    <!-- Mawar baringan: lingkaran jarak dan garis arah tiap 10 derajat -->
    <svg class="rings" viewBox="-500 -500 1000 1000" aria-hidden="true" fill="none" stroke="#3D5262">
        <?php foreach ([110, 180, 250, 320, 390] as $r): ?><circle r="<?= $r ?>"/><?php endforeach; ?>
        <?php for ($d = 0; $d < 360; $d += 10): ?><path d="M0 <?= $d % 30 ? -238 : -226 ?>V-250" stroke="<?= $d % 90 ? '#6B8292' : '#F2B233' ?>" stroke-width="<?= $d % 30 ? 1 : 2 ?>" transform="rotate(<?= $d ?>)"/><?php endfor; ?>
        <?php for ($d = 0; $d < 360; $d += 30): ?><text y="-258" transform="rotate(<?= $d ?>)" text-anchor="middle" stroke="none" fill="#A9BBC7" font-family="Barlow Condensed" font-size="13"><?= str_pad((string) $d, 3, '0', STR_PAD_LEFT) ?></text><?php endfor; ?>
        <path d="M-500 0H500M0 -500V500" stroke-dasharray="2 8"/>
    </svg>
    <div class="login-wrap">
        <div class="login-logo">
            <div class="brand">TFG</div>
            <div class="sub">Tactical Floor Game</div>
        </div>

        <div class="login-card">
            <h5>Masuk</h5>

            <?php if (session()->getFlashdata('error')): ?>
            <div class="alert-danger-custom">
                <i class="fa fa-circle-exclamation me-2"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
            <?php endif; ?>

            <form action="/auth/login" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="email@tnial.mil.id"
                        value="<?= old('email') ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fa fa-right-to-bracket me-2"></i>Masuk
                </button>
            </form>
        </div>

        <div class="login-copy">© 2026 RIZQIMAULUDIN</div>
    </div>
</body>

</html>