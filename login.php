<?php
require_once 'config.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: student_dashboard.php");
            }
            exit;
        } else {
            $error = "Email atau password salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Absensia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <style>
        :root {
            --bg-cream: #F3E5D8;
            --bg-cream-deep: #ECD8C6;
            --card-surface: rgba(250, 244, 238, 0.96);
            --input-surface: #FCF8F4;
            --input-border: #E5D3C3;
            --input-border-focus: #7A5339;
            --btn-brown: #7A5339;
            --btn-brown-hover: #62412B;
            --text-primary: #2B170A;
            --text-secondary: #4D382B;
            --text-muted: #9A877B;
            --line-soft: #E5D4C6;
            --focus-ring: rgba(122, 83, 57, 0.24);
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100%;
            width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: radial-gradient(circle at 18% 14%, rgba(255, 250, 245, 0.65), transparent 48%),
                        linear-gradient(160deg, var(--bg-cream) 0%, var(--bg-cream-deep) 100%);
            color: var(--text-primary);
            line-height: 1.5;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        /* Desain Latar Belakang Bergerak & Bisa Pecah Saat Diklik */
        .bg-interactive-layer {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            overflow: hidden;
            pointer-events: none;
        }

        .interactive-orb {
            position: absolute;
            pointer-events: auto;
            cursor: pointer;
            will-change: transform, opacity;
            transition: filter 0.2s ease;
        }

        .interactive-orb:hover {
            filter: brightness(1.04);
        }

        .orb-1 {
            top: -70px;
            right: -60px;
            width: 280px;
            height: 280px;
            background: rgba(122, 83, 57, 0.14);
            border: 1px solid rgba(122, 83, 57, 0.18);
            border-radius: 58% 42% 62% 38% / 44% 58% 42% 56%;
            animation: driftOne 14s ease-in-out infinite;
        }

        .orb-2 {
            top: 28%;
            left: -85px;
            width: 240px;
            height: 290px;
            background: rgba(201, 173, 150, 0.24);
            border: 1px solid rgba(122, 83, 57, 0.15);
            border-radius: 62% 38% 48% 52% / 42% 56% 44% 58%;
            animation: driftTwo 17s ease-in-out infinite;
        }

        .orb-3 {
            bottom: -95px;
            right: 10%;
            width: 310px;
            height: 220px;
            background: rgba(92, 56, 32, 0.12);
            border: 1px solid rgba(92, 56, 32, 0.16);
            border-radius: 64% 36% 42% 58% / 66% 48% 52% 34%;
            animation: driftThree 15s ease-in-out infinite;
        }

        .orb-4 {
            top: 16%;
            left: 16%;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255, 252, 248, 0.22);
            border: 1.5px dashed rgba(122, 83, 57, 0.24);
            animation: spinOrb 24s linear infinite;
        }

        .orb-5 {
            bottom: 16%;
            left: 14%;
            width: 155px;
            height: 155px;
            border-radius: 50%;
            background: rgba(122, 83, 57, 0.09);
            border: 1.5px solid rgba(122, 83, 57, 0.16);
            animation: pulseOrb 11s ease-in-out infinite;
        }

        .orb-6 {
            top: 19%;
            right: 16%;
            width: 112px;
            height: 112px;
            border-radius: 24px;
            background: rgba(201, 173, 150, 0.16);
            border: 1px solid rgba(122, 83, 57, 0.16);
            animation: tiltOrb 13s ease-in-out infinite;
        }

        .interactive-orb.is-shattered {
            pointer-events: none;
            opacity: 0;
            transform: scale(0.35);
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.28s ease;
        }

        .shard-piece {
            position: fixed;
            pointer-events: none;
            z-index: 2;
            will-change: transform, opacity;
            animation: shardBurst var(--dur, 760ms) cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes shardBurst {
            0% {
                opacity: 0.95;
                transform: translate3d(0, 0, 0) rotate(0deg) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate3d(var(--tx, 60px), var(--ty, -70px), 0) rotate(var(--rot, 145deg)) scale(0.45);
            }
        }

        @keyframes driftOne {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(-14deg);
            }
            50% {
                transform: translate3d(-18px, 22px, 0) rotate(-6deg);
            }
        }

        @keyframes driftTwo {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(14deg);
            }
            50% {
                transform: translate3d(20px, -22px, 0) rotate(7deg);
            }
        }

        @keyframes driftThree {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(-8deg);
            }
            50% {
                transform: translate3d(16px, -18px, 0) rotate(-14deg);
            }
        }

        @keyframes spinOrb {
            0% {
                transform: rotate(0deg) translate3d(0, 0, 0);
            }
            50% {
                transform: rotate(180deg) translate3d(8px, -8px, 0);
            }
            100% {
                transform: rotate(360deg) translate3d(0, 0, 0);
            }
        }

        @keyframes pulseOrb {
            0%, 100% {
                transform: translate3d(0, 0, 0) scale(1);
            }
            50% {
                transform: translate3d(10px, -10px, 0) scale(1.06);
            }
        }

        @keyframes tiltOrb {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(10deg);
            }
            50% {
                transform: translate3d(-12px, 14px, 0) rotate(-12deg);
            }
        }

        /* Navbar Atas */
        .top-navbar {
            position: relative;
            z-index: 10;
            max-width: 1180px;
            margin: 0 auto;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            border-radius: 8px;
            padding: 4px 6px;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .brand-logo:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }

        .brand-icon {
            width: 28px;
            height: 28px;
            border: 2px solid var(--text-primary);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            font-weight: 800;
            background-color: rgba(255, 255, 255, 0.35);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-links a {
            position: relative;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 0.92rem;
            font-weight: 500;
            padding: 4px 2px;
            transition: color 0.2s ease;
        }

        .nav-links a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 1.5px;
            background-color: var(--text-primary);
            transform: scaleX(0);
            transform-origin: left center;
            transition: transform 0.22s ease;
        }

        .nav-links a:hover::after,
        .nav-links a.active::after {
            transform: scaleX(1);
        }

        .nav-links a.active {
            font-weight: 600;
        }

        /* Wrapper Kartu Login */
        .auth-wrapper {
            position: relative;
            z-index: 5;
            min-height: calc(100vh - 76px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px 48px;
        }

        .auth-card {
            width: 100%;
            max-width: 348px;
            background-color: var(--card-surface);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.75);
            border-radius: 18px;
            padding: 28px 24px 26px;
            box-shadow: 0 14px 32px rgba(43, 23, 10, 0.14);
            animation: cardEnter 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .auth-header h2 {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.02em;
            line-height: 1.25;
            margin-bottom: 4px;
        }

        .auth-header p {
            font-size: 0.82rem;
            font-weight: 400;
            color: var(--text-secondary);
        }

        .alert-box {
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 14px;
            line-height: 1.45;
        }

        .alert-error {
            background-color: #FDECEA;
            color: #9E2A22;
            border: 1px solid #F3C4BF;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 11px;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 13px;
            color: var(--text-primary);
            font-size: 0.98rem;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }

        .input-field {
            width: 100%;
            height: 40px;
            padding: 0 14px 0 38px;
            border: 1px solid var(--input-border);
            border-radius: 7px;
            background-color: var(--input-surface);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 0.86rem;
            font-weight: 400;
            outline: none;
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-field.has-toggle {
            padding-right: 38px;
        }

        .password-toggle-btn {
            position: absolute;
            right: 8px;
            width: 28px;
            height: 28px;
            border: none;
            border-radius: 6px;
            background: transparent;
            color: var(--text-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.95rem;
            transition: color 0.2s ease, background-color 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: var(--text-primary);
            background-color: rgba(122, 83, 57, 0.08);
        }

        .input-field::placeholder {
            color: var(--text-muted);
            font-weight: 400;
        }

        .input-field:hover {
            border-color: #D5BEA9;
        }

        .input-field:focus {
            border-color: var(--input-border-focus);
            background-color: #FFFFFF;
            box-shadow: 0 0 0 3px var(--focus-ring);
        }

        .input-group:focus-within .input-icon {
            color: var(--btn-brown);
        }

        .forgot-row {
            display: flex;
            justify-content: flex-end;
            margin-top: -4px;
            margin-bottom: 2px;
        }

        .forgot-row a {
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 0.72rem;
            font-weight: 400;
            transition: color 0.2s ease, opacity 0.2s ease;
        }

        .forgot-row a:hover {
            color: var(--text-primary);
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .btn-submit {
            width: 100%;
            height: 40px;
            border: none;
            border-radius: 7px;
            background-color: var(--btn-brown);
            color: #FFFFFF;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: -0.01em;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(98, 65, 43, 0.22);
            transition: background-color 0.2s ease, transform 0.18s ease, box-shadow 0.2s ease;
        }

        .btn-submit:hover {
            background-color: var(--btn-brown-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(98, 65, 43, 0.28);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .divider-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 14px 0 12px;
            color: var(--text-muted);
            font-size: 0.75rem;
            font-weight: 400;
        }

        .divider-row::before,
        .divider-row::after {
            content: "";
            flex: 1;
            height: 1px;
            background-color: var(--line-soft);
        }

        .btn-outline-home {
            width: 100%;
            height: 40px;
            border: 1px solid var(--input-border);
            border-radius: 7px;
            background-color: var(--input-surface);
            color: var(--text-primary);
            text-decoration: none;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.18s ease;
        }

        .btn-outline-home:hover {
            background-color: #FFFFFF;
            border-color: #D2B8A2;
            transform: translateY(-1px);
        }

        .btn-outline-home:active {
            transform: translateY(0);
        }

        .btn-outline-home i {
            font-size: 0.95rem;
            color: var(--text-primary);
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        @keyframes cardEnter {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 600px) {
            .top-navbar {
                padding: 16px 16px;
            }

            .nav-links {
                gap: 14px;
            }

            .nav-links a {
                font-size: 0.86rem;
            }

            .auth-wrapper {
                padding: 20px 14px 36px;
            }

            .auth-card {
                padding: 24px 20px 22px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <!-- Desain Latar Belakang Bergerak & Bisa Pecah Saat Diklik -->
    <div class="bg-interactive-layer" id="bgInteractiveLayer" aria-hidden="true">
        <div class="interactive-orb orb-1" data-color="rgba(122, 83, 57, 0.28)" data-border="rgba(122, 83, 57, 0.36)"></div>
        <div class="interactive-orb orb-2" data-color="rgba(201, 173, 150, 0.45)" data-border="rgba(122, 83, 57, 0.28)"></div>
        <div class="interactive-orb orb-3" data-color="rgba(92, 56, 32, 0.25)" data-border="rgba(92, 56, 32, 0.34)"></div>
        <div class="interactive-orb orb-4" data-color="rgba(255, 252, 248, 0.45)" data-border="rgba(122, 83, 57, 0.35)"></div>
        <div class="interactive-orb orb-5" data-color="rgba(122, 83, 57, 0.22)" data-border="rgba(122, 83, 57, 0.3)"></div>
        <div class="interactive-orb orb-6" data-color="rgba(201, 173, 150, 0.36)" data-border="rgba(122, 83, 57, 0.28)"></div>
    </div>

    <!-- Navbar -->
    <header class="top-navbar">
        <a href="index.php" class="brand-logo" aria-label="Beranda Absensia">
            <span class="brand-icon"><i class="bi bi-check-lg"></i></span>
            <span>Absensia</span>
        </a>
        <nav class="nav-links" aria-label="Navigasi Utama">
            <a href="index.php">Beranda</a>
            <a href="register.php">Registrasi</a>
            <a href="login.php" class="active">Login</a>
        </nav>
    </header>

    <!-- Form Login -->
    <main class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Login</h2>
                <p>Masuk ke akun kamu</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-box alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="login-form">
                <div class="input-group">
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
                    <input
                        type="email"
                        name="email"
                        class="input-field"
                        placeholder="Email"
                        value="<?= htmlspecialchars($email) ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="input-group">
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        name="password"
                        class="input-field has-toggle"
                        placeholder="Password"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle-btn"
                        aria-label="Lihat password"
                        aria-pressed="false"
                    >
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="forgot-row">
                    <a href="lupa_password.php">Lupa password?</a>
                </div>

                <button type="submit" class="btn-submit">Login</button>
            </form>

            <div class="divider-row">atau</div>

            <a href="index.php" class="btn-outline-home">
                <i class="bi bi-house-door-fill" aria-hidden="true"></i>
                <span>Kembali ke beranda</span>
            </a>
        </div>
    </main>

    <script>
        (function () {
            document.querySelectorAll('.password-toggle-btn').forEach((btn) => {
                const group = btn.closest('.input-group');
                const input = group ? group.querySelector('input[type="password"], input[type="text"]') : null;
                const icon = btn.querySelector('i');
                if (!input) return;

                btn.addEventListener('click', function () {
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');
                    if (icon) {
                        icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                        icon.setAttribute('aria-hidden', 'true');
                    }
                });
            });
        })();

        (function () {
            const layer = document.getElementById('bgInteractiveLayer');
            const orbs = document.querySelectorAll('.interactive-orb');
            if (!layer || !orbs.length) return;

            const polygons = [
                'polygon(50% 0%, 100% 38%, 82% 100%, 18% 100%, 0% 38%)',
                'polygon(15% 0%, 100% 18%, 85% 100%, 0% 78%)',
                'polygon(0% 14%, 88% 0%, 100% 86%, 12% 100%)',
                'polygon(25% 0%, 100% 25%, 75% 100%, 0% 75%)',
                'polygon(8% 12%, 95% 24%, 72% 100%, 0% 76%)',
                'polygon(50% 0%, 96% 42%, 68% 100%, 24% 92%, 4% 36%)'
            ];

            function spawnShards(orb, clickX, clickY) {
                const rect = orb.getBoundingClientRect();
                const originX = typeof clickX === 'number' && clickX > 0 ? clickX : rect.left + rect.width / 2;
                const originY = typeof clickY === 'number' && clickY > 0 ? clickY : rect.top + rect.height / 2;
                const fill = orb.getAttribute('data-color') || 'rgba(122, 83, 57, 0.28)';
                const stroke = orb.getAttribute('data-border') || 'rgba(122, 83, 57, 0.38)';
                const count = 9;

                for (let i = 0; i < count; i++) {
                    const shard = document.createElement('div');
                    shard.className = 'shard-piece';

                    const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.45;
                    const distance = 65 + Math.random() * 115;
                    const tx = Math.cos(angle) * distance;
                    const ty = Math.sin(angle) * distance - 18;
                    const rot = (Math.random() > 0.5 ? 1 : -1) * (90 + Math.random() * 170);
                    const size = 22 + Math.random() * 28;
                    const dur = 640 + Math.random() * 320;

                    shard.style.left = `${originX - size / 2}px`;
                    shard.style.top = `${originY - size / 2}px`;
                    shard.style.width = `${size}px`;
                    shard.style.height = `${size}px`;
                    shard.style.background = fill;
                    shard.style.border = `1px solid ${stroke}`;
                    shard.style.clipPath = polygons[i % polygons.length];
                    shard.style.setProperty('--tx', `${tx.toFixed(1)}px`);
                    shard.style.setProperty('--ty', `${ty.toFixed(1)}px`);
                    shard.style.setProperty('--rot', `${rot.toFixed(1)}deg`);
                    shard.style.setProperty('--dur', `${Math.round(dur)}ms`);

                    layer.appendChild(shard);

                    shard.addEventListener('animationend', () => {
                        shard.remove();
                    }, { once: true });
                }
            }

            orbs.forEach((orb) => {
                orb.addEventListener('click', function (e) {
                    if (orb.classList.contains('is-shattered')) return;

                    orb.classList.add('is-shattered');
                    spawnShards(orb, e.clientX, e.clientY);

                    window.setTimeout(() => {
                        orb.classList.remove('is-shattered');
                    }, 3800);
                });
            });
        })();
    </script>

</body>
</html>