<?php
require_once 'config.php';

$error = '';
$success = '';
$name = '';
$email = '';
$kelas = '';

$daftarKelas = [
    'X RPL 1',
    'X RPL 2',
    'X RPL 3',
    'XI 1',
    'XI 2',
    'XI 3',
    'XII 1',
    'XII 2',
    'XII 3',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $kelas    = trim($_POST['kelas'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($kelas) || empty($password)) {
        $error = "Semua kolom wajib diisi!";
    } elseif (!in_array($kelas, $daftarKelas, true)) {
        $error = "Pilihan kelas tidak valid!";
    } elseif ($password !== $confirm) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email sudah terdaftar, silakan gunakan email lain.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, name, email, kelas, password, role)
                 VALUES (?, ?, ?, ?, ?, 'student')"
            );

            if ($insert->execute([$name, $name, $email, $kelas, $hashed])) {
                $success = "Registrasi berhasil! Silakan login.";
                $name = '';
                $email = '';
                $kelas = '';
            } else {
                $error = "Terjadi kesalahan saat mendaftar.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - Absensia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <style>
        :root {
            --bg-cream: #F3E5D8;
            --bg-cream-deep: #ECD9C8;
            --card-surface: rgba(250, 244, 238, 0.94);
            --input-surface: #FCF8F4;
            --input-border: #E5D3C3;
            --input-border-focus: #7A5339;
            --btn-brown: #7A5339;
            --btn-brown-hover: #62412B;
            --text-primary: #2B170A;
            --text-secondary: #4D382B;
            --text-muted: #9A877B;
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
            background: radial-gradient(circle at 15% 15%, rgba(255, 250, 245, 0.65), transparent 48%),
                        linear-gradient(160deg, var(--bg-cream) 0%, var(--bg-cream-deep) 100%);
            color: var(--text-primary);
            line-height: 1.5;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        /* Desain Latar Belakang Transparan Bergerak */
        .bg-transparent-art {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .glass-blob-1 {
            position: absolute;
            top: -85px;
            right: -70px;
            width: 310px;
            height: 310px;
            background: rgba(122, 83, 57, 0.14);
            border: 1px solid rgba(122, 83, 57, 0.18);
            border-radius: 56% 44% 62% 38% / 45% 58% 42% 55%;
            backdrop-filter: blur(2px);
            will-change: transform;
            animation: floatBlobOne 14s ease-in-out infinite;
        }

        .glass-blob-2 {
            position: absolute;
            top: 24%;
            left: -95px;
            width: 270px;
            height: 330px;
            background: rgba(201, 173, 150, 0.24);
            border: 1px solid rgba(122, 83, 57, 0.14);
            border-radius: 63% 37% 47% 53% / 42% 55% 45% 58%;
            will-change: transform;
            animation: floatBlobTwo 17s ease-in-out infinite;
        }

        .glass-blob-3 {
            position: absolute;
            bottom: -105px;
            right: 8%;
            width: 340px;
            height: 240px;
            background: rgba(92, 56, 32, 0.12);
            border: 1px solid rgba(92, 56, 32, 0.16);
            border-radius: 62% 38% 44% 56% / 64% 48% 52% 36%;
            will-change: transform;
            animation: floatBlobThree 15s ease-in-out infinite;
        }

        .glass-ring-top {
            position: absolute;
            top: 14%;
            left: 18%;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 1.5px dashed rgba(122, 83, 57, 0.22);
            background: rgba(255, 253, 250, 0.16);
            will-change: transform;
            animation: spinRingSlow 28s linear infinite;
        }

        .glass-ring-bottom {
            position: absolute;
            bottom: 14%;
            left: 12%;
            width: 190px;
            height: 190px;
            border-radius: 50%;
            border: 1.5px solid rgba(122, 83, 57, 0.15);
            background: rgba(255, 253, 250, 0.12);
            will-change: transform;
            animation: pulseRingSoft 11s ease-in-out infinite;
        }

        .glass-grid-dots {
            position: absolute;
            top: 18%;
            right: 14%;
            width: 140px;
            height: 140px;
            background-image: radial-gradient(rgba(92, 56, 32, 0.22) 1.5px, transparent 1.5px);
            background-size: 16px 16px;
            opacity: 0.72;
            will-change: transform;
            animation: driftDots 12s ease-in-out infinite;
        }

        @keyframes floatBlobOne {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(-14deg) scale(1);
            }
            50% {
                transform: translate3d(-18px, 22px, 0) rotate(-7deg) scale(1.04);
            }
        }

        @keyframes floatBlobTwo {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(15deg) scale(1);
            }
            50% {
                transform: translate3d(20px, -24px, 0) rotate(8deg) scale(1.03);
            }
        }

        @keyframes floatBlobThree {
            0%, 100% {
                transform: translate3d(0, 0, 0) rotate(-8deg) scale(1);
            }
            50% {
                transform: translate3d(16px, -18px, 0) rotate(-14deg) scale(1.05);
            }
        }

        @keyframes spinRingSlow {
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

        @keyframes pulseRingSoft {
            0%, 100% {
                transform: translate3d(0, 0, 0) scale(1);
            }
            50% {
                transform: translate3d(10px, -12px, 0) scale(1.06);
            }
        }

        @keyframes driftDots {
            0%, 100% {
                transform: translate3d(0, 0, 0);
            }
            50% {
                transform: translate3d(-12px, 14px, 0);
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
            background-color: rgba(255, 255, 255, 0.45);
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

        /* Wrapper Kartu Registrasi */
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
            border: 1px solid rgba(255, 255, 255, 0.72);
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

        /* Pesan Notifikasi */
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

        .alert-success {
            background-color: #EAF6EE;
            color: #1F6B3B;
            border: 1px solid #BDE3CA;
        }

        /* Form & Input Group */
        .register-form {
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
            transition: color 0.2s ease, transform 0.2s ease;
        }

        .select-chevron {
            position: absolute;
            right: 12px;
            color: var(--text-secondary);
            font-size: 0.85rem;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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

        .select-field {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 34px;
            cursor: pointer;
        }

        .select-field.is-placeholder {
            color: var(--text-muted);
        }

        .select-field option {
            color: var(--text-primary);
            background-color: #FCF8F4;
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

        .input-group:focus-within .input-icon,
        .input-group:focus-within .select-chevron {
            color: var(--btn-brown);
        }

        .btn-submit {
            margin-top: 4px;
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

        .auth-footer-text {
            margin-top: 14px;
            text-align: center;
            font-size: 0.8rem;
            font-weight: 400;
            color: var(--text-secondary);
        }

        .auth-footer-text a {
            color: var(--text-primary);
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px solid transparent;
            transition: border-color 0.2s ease, opacity 0.2s ease;
        }

        .auth-footer-text a:hover {
            border-bottom-color: var(--text-primary);
            opacity: 0.85;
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

            .glass-ring-top,
            .glass-grid-dots {
                opacity: 0.45;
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
    <!-- Desain Transparan Bergerak di Belakang Halaman -->
    <div class="bg-transparent-art" aria-hidden="true">
        <div class="glass-blob-1"></div>
        <div class="glass-blob-2"></div>
        <div class="glass-blob-3"></div>
        <div class="glass-ring-top"></div>
        <div class="glass-ring-bottom"></div>
        <div class="glass-grid-dots"></div>
    </div>

    <!-- Navbar -->
    <header class="top-navbar">
        <a href="index.php" class="brand-logo" aria-label="Beranda Absensia">
            <span class="brand-icon"><i class="bi bi-check-lg"></i></span>
            <span>Absensia</span>
        </a>
        <nav class="nav-links" aria-label="Navigasi Utama">
            <a href="index.php">Beranda</a>
            <a href="register.php" class="active">Registrasi</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <!-- Form Registrasi -->
    <main class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Registrasi Akun</h2>
                <p>Daftar sekarang untuk menggunakan absensia</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-box alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-box alert-success" role="status"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="register-form">
                <div class="input-group">
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                    <input
                        type="text"
                        name="name"
                        class="input-field"
                        placeholder="Nama Lengkap"
                        value="<?= htmlspecialchars($name) ?>"
                        autocomplete="name"
                        required
                    >
                </div>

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
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-book"></i></span>
                    <select
                        name="kelas"
                        id="kelasSelect"
                        class="input-field select-field <?= $kelas === '' ? 'is-placeholder' : '' ?>"
                        aria-label="Pilih Kelas"
                        required
                    >
                        <option value="" disabled <?= $kelas === '' ? 'selected' : '' ?>>Pilih Kelas</option>
                        <?php foreach ($daftarKelas as $opsiKelas): ?>
                            <option value="<?= htmlspecialchars($opsiKelas) ?>" <?= $kelas === $opsiKelas ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opsiKelas) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="select-chevron" aria-hidden="true"><i class="bi bi-chevron-down"></i></span>
                </div>

                <div class="input-group">
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        name="password"
                        class="input-field has-toggle"
                        placeholder="Password"
                        autocomplete="new-password"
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

                <div class="input-group">
                    <span class="input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        name="confirm_password"
                        class="input-field has-toggle"
                        placeholder="Konfirmasi Password"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle-btn"
                        aria-label="Lihat konfirmasi password"
                        aria-pressed="false"
                    >
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>

                <button type="submit" class="btn-submit">Daftar Akun</button>
            </form>

            <div class="auth-footer-text">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </div>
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
            const kelasSelect = document.getElementById('kelasSelect');
            if (!kelasSelect) return;

            function syncPlaceholderColor() {
                kelasSelect.classList.toggle('is-placeholder', kelasSelect.value === '');
            }

            kelasSelect.addEventListener('change', syncPlaceholderColor);
            syncPlaceholderColor();
        })();
    </script>

</body>
</html>