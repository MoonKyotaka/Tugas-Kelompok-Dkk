<?php
require_once 'config.php';

// Jika sudah login, arahkan langsung ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensia - Beranda</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <style>
        :root {
            --bg-cream: #F6ECE2;
            --bg-cream-deep: #F2E5D8;
            --text-primary: #2B170A;
            --text-secondary: #4B3629;
            --brown-dark: #5C3820;
            --brown-mid: #744B30;
            --brown-tan: #C9AD96;
            --btn-brown: #7A543B;
            --btn-brown-hover: #64422C;
            --focus-ring: rgba(122, 84, 59, 0.28);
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
            background: linear-gradient(180deg, var(--bg-cream) 0%, var(--bg-cream-deep) 100%);
            color: var(--text-primary);
            position: relative;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Ornamen Bentuk Organik Cokelat Sesuai Desain */
        .organic-shapes {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .shape-top-right {
            position: absolute;
            top: -40px;
            right: -75px;
            width: 240px;
            height: 360px;
            background-color: var(--brown-dark);
            border-radius: 58% 42% 48% 52% / 44% 52% 48% 56%;
            transform: rotate(-16deg);
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .shape-mid-left {
            position: absolute;
            top: 45%;
            left: -135px;
            width: 240px;
            height: 350px;
            background-color: var(--brown-tan);
            border-radius: 62% 38% 54% 46% / 46% 58% 42% 54%;
            transform: rotate(12deg);
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .shape-bottom-right {
            position: absolute;
            bottom: -125px;
            right: -35px;
            width: 310px;
            height: 225px;
            background-color: var(--brown-mid);
            border-radius: 64% 36% 42% 58% / 68% 54% 46% 32%;
            transform: rotate(-6deg);
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Navbar Atas */
        .top-navbar {
            position: relative;
            z-index: 10;
            max-width: 1180px;
            margin: 0 auto;
            padding: 20px 28px;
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
            gap: 22px;
        }

        .nav-links a {
            position: relative;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 0.95rem;
            font-weight: 500;
            padding: 4px 2px;
            border-radius: 6px;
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

        /* Konten Utama */
        .landing-container {
            position: relative;
            z-index: 5;
            max-width: 1180px;
            margin: 0 auto;
            padding: 56px 28px 96px;
            display: flex;
            flex-direction: column;
            gap: 88px;
        }

        .hero-section {
            max-width: 560px;
            animation: fadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .hero-title {
            font-size: clamp(2.35rem, 5vw, 3.25rem);
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.12;
            letter-spacing: -0.03em;
            margin-bottom: 10px;
        }

        .hero-subtitle {
            font-size: clamp(1.1rem, 2.2vw, 1.45rem);
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.35;
            letter-spacing: -0.015em;
            margin-bottom: 24px;
            max-width: 24ch;
        }

        .btn-primary-brown {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background-color: var(--btn-brown);
            color: #FFFFFF;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            padding: 12px 22px;
            border-radius: 10px;
            box-shadow: 0 6px 18px rgba(92, 56, 32, 0.18);
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-primary-brown:hover {
            background-color: var(--btn-brown-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(92, 56, 32, 0.24);
        }

        .btn-primary-brown:active {
            transform: translateY(0);
        }

        .btn-primary-brown i {
            font-size: 1.05rem;
            transition: transform 0.2s ease;
        }

        .btn-primary-brown:hover i {
            transform: translateX(3px);
        }

        /* Bagian Tentang Absensia */
        .about-section {
            max-width: 490px;
            animation: fadeUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .about-title {
            font-size: clamp(1.65rem, 3.2vw, 2.15rem);
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.2;
            letter-spacing: -0.025em;
            margin-bottom: 10px;
        }

        .about-desc {
            font-size: clamp(0.95rem, 1.7vw, 1.08rem);
            font-weight: 400;
            color: var(--text-secondary);
            line-height: 1.55;
            max-width: 42ch;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(14px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Penyesuaian Layar Tablet & Mobile */
        @media (max-width: 768px) {
            .top-navbar {
                padding: 16px 20px;
            }

            .nav-links {
                gap: 14px;
            }

            .nav-links a {
                font-size: 0.88rem;
            }

            .landing-container {
                padding: 52px 22px 92px;
                gap: 112px;
            }

            .shape-top-right {
                top: -45px;
                right: -115px;
                width: 215px;
                height: 315px;
            }

            .shape-mid-left {
                top: 46%;
                left: -155px;
                width: 210px;
                height: 310px;
            }

            .shape-bottom-right {
                bottom: -115px;
                right: -55px;
                width: 270px;
                height: 205px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <!-- Ornamen Bentuk Organik Cokelat -->
    <div class="organic-shapes" aria-hidden="true">
        <div class="shape-top-right"></div>
        <div class="shape-mid-left"></div>
        <div class="shape-bottom-right"></div>
    </div>

    <!-- Navbar -->
    <header class="top-navbar">
        <a href="index.php" class="brand-logo" aria-label="Beranda Absensia">
            <span class="brand-icon"><i class="bi bi-check-lg"></i></span>
            <span>Absensia</span>
        </a>
        <nav class="nav-links" aria-label="Navigasi Utama">
            <a href="index.php" class="active">Beranda</a>
            <a href="register.php">Registrasi</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <!-- Konten Utama -->
    <main class="landing-container">
        <section class="hero-section" aria-labelledby="hero-heading">
            <h1 id="hero-heading" class="hero-title">Absensia</h1>
            <p class="hero-subtitle">Kelola Ketidakhadiran sekolah dengan mudah dan efisien!</p>
            <a href="login.php" class="btn-primary-brown">
                <span>Masuk Sekarang</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </section>

        <section class="about-section" aria-labelledby="about-heading">
            <h2 id="about-heading" class="about-title">Tentang Absensia</h2>
            <p class="about-desc">
                Absensia adalah aplikasi absensi online untuk memantau dan mengelola ketidakhadiran siswa secara praktis, transparan, dan real-time.
            </p>
        </section>
    </main>

</body>
</html>