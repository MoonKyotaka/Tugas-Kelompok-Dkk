<?php
require_once 'config.php';
requireLogin('student');

$userId = (int)$_SESSION['user_id'];

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$student = $stmtUser->fetch(PDO::FETCH_ASSOC);

$kelasTerdaftar = '';
foreach (['kelas', 'class', 'grade'] as $colKelas) {
    if (!empty($student[$colKelas]) && trim((string)$student[$colKelas]) !== '') {
        $kelasTerdaftar = trim((string)$student[$colKelas]);
        break;
    }
}
if ($kelasTerdaftar === '') {
    $kelasTerdaftar = '-';
}

$hasAvatar = !empty($student['avatar']) && file_exists($uploadDir . basename((string)$student['avatar']));
$avatarUrl = $hasAvatar ? 'uploads/' . rawurlencode(basename((string)$student['avatar'])) . '?v=' . time() : '';

$stmtAbsen = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE user_id = ? AND status = 'Disetujui'");
$stmtAbsen->execute([$userId]);
$hariTidakHadir = (int)$stmtAbsen->fetchColumn();

$totalHari = 20;
$hariHadir = max(0, $totalHari - $hariTidakHadir);
$persenHadir = round(($hariHadir / $totalHari) * 100);
$persenAbsen = 100 - $persenHadir;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Absensia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <style>
        :root {
            --brown-sidebar: #6B442E;
            --brown-btn: #6B442E;
            --brown-menu-active: #8C6750;
            --bg-cream: #F9ECE2;
            --card-white: #FFFDFB;
            --line-soft: #E8D5C6;
            --text-dark: #2B180C;
            --text-muted: #7C5C49;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            overflow-x: clip;
        }

        body {
            background-color: var(--bg-cream);
            color: var(--text-dark);
            line-height: 1.5;
            display: flex;
            gap: 24px;
        }

        body.drawer-open {
            overflow: hidden;
        }

        /* Backdrop Sidebar HP Sama Seperti Admin Dashboard */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(26, 14, 7, 0.5);
            backdrop-filter: blur(2px);
            z-index: 2900;
        }

        .sidebar-backdrop.show {
            display: block;
        }

        /* Sidebar Sama Seperti Admin Dashboard */
        .sidebar {
            width: 246px;
            min-width: 246px;
            min-height: 100vh;
            align-self: stretch;
            background: linear-gradient(180deg, #6E4630 0%, #623D28 100%);
            border-radius: 0 22px 22px 0;
            padding: 22px 16px 18px;
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            box-shadow: 4px 0 22px rgba(92, 56, 36, 0.14);
            z-index: 3000;
            transition: transform 0.25s ease;
        }

        .sidebar-top {
            display: flex;
            flex-direction: column;
        }

        .sidebar-header-row {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 4px 8px 18px;
            margin-bottom: 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.16);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #FFFFFF;
            text-decoration: none;
            font-size: 1.32rem;
            font-weight: 800;
            letter-spacing: 0.2px;
        }

        .sidebar-brand i {
            font-size: 1.5rem;
            line-height: 1;
        }

        .sidebar-close-mobile {
            display: none;
            position: absolute;
            right: 0;
            top: 2px;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.1);
            color: #FFFFFF;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            cursor: pointer;
        }

        .sidebar-profile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 18px 8px 20px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.16);
            width: 100%;
        }

        .avatar-display-box {
            position: relative;
            width: 104px;
            height: 104px;
            border-radius: 50%;
            background-color: transparent;
            color: #FFFFFF;
            border: 2px solid #FFFFFF;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            overflow: hidden;
            user-select: none;
        }

        .avatar-display-box.has-photo {
            border: 2.5px solid #FFFFFF;
        }

        .avatar-display-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .avatar-display-box i.bi-person-fill {
            font-size: 4.5rem;
            line-height: 1;
            color: #FFFFFF;
        }

        .profile-name {
            font-size: 1.18rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.3;
            margin-bottom: 7px;
            max-width: 100%;
            overflow-wrap: anywhere;
        }

        .kelas-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background-color: #FFFFFF;
            color: var(--brown-sidebar);
            font-size: 0.68rem;
            font-weight: 800;
            padding: 4px 14px;
            border-radius: 999px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .kelas-badge i {
            font-size: 0.82rem;
            line-height: 1;
            flex-shrink: 0;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-top: 10px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 11px 15px;
            border-radius: 12px;
            color: rgba(255, 255, 255, 0.94);
            text-decoration: none;
            font-size: 0.89rem;
            font-weight: 600;
            transition: background-color 0.16s ease, transform 0.14s ease, color 0.16s ease;
        }

        .menu-item i {
            font-size: 1.14rem;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
        }

        .menu-item span {
            line-height: 1.3;
        }

        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.13);
            color: #FFFFFF;
            transform: translateX(2px);
        }

        .menu-item.active {
            background-color: var(--brown-menu-active);
            color: #FFFFFF;
            font-weight: 700;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.12);
        }

        /* Bagian Log Out Sama Seperti Admin Dashboard */
        .sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.35);
            padding-top: 13px;
            margin-top: 18px;
        }

        .logout-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #FFFFFF;
            background: transparent;
            border: none;
            width: 100%;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 9px 12px;
            border-radius: 10px;
            transition: background-color 0.18s ease;
        }

        .logout-link i {
            font-size: 1.12rem;
        }

        .logout-link:hover {
            background-color: rgba(255, 255, 255, 0.14);
        }

        /* Modal Konfirmasi Log Out Sama Seperti Admin Dashboard */
        .logout-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(249, 236, 226, 0.72);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            z-index: 6000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .logout-modal-backdrop.show {
            display: flex;
        }

        .logout-modal-card {
            position: relative;
            width: 100%;
            max-width: 720px;
            background-color: #FAF6F3;
            border: 1.5px solid #ECE2DA;
            border-radius: 26px;
            padding: 46px 36px 40px;
            box-shadow: 0 20px 50px rgba(43, 24, 12, 0.16);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .logout-modal-close {
            position: absolute;
            top: 22px;
            right: 24px;
            width: 36px;
            height: 36px;
            border: none;
            background: transparent;
            color: #1A110B;
            font-size: 1.35rem;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border-radius: 8px;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }

        .logout-modal-close:hover {
            background-color: rgba(92, 58, 38, 0.08);
            transform: scale(1.06);
        }

        .logout-door-art {
            width: 152px;
            height: 146px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: #5C3A26;
        }

        .logout-door-art i.bi-door-open-fill {
            font-size: 6.5rem;
            line-height: 1;
            color: #5C3A26;
        }

        .logout-door-badge {
            position: absolute;
            bottom: 6px;
            right: 14px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: #FAF6F3;
            border: 1.5px solid #E5D5C8;
            color: #5C3A26;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            box-shadow: 0 3px 8px rgba(43, 24, 12, 0.1);
        }

        .logout-modal-title {
            font-size: 2rem;
            font-weight: 800;
            color: #1A110B;
            line-height: 1.25;
            margin-bottom: 8px;
        }

        .logout-modal-desc {
            font-size: 1.05rem;
            font-weight: 500;
            color: #3D2B20;
            line-height: 1.45;
            margin-bottom: 30px;
        }

        .logout-modal-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            width: 100%;
            max-width: 460px;
        }

        .btn-logout-cancel {
            flex: 1;
            height: 50px;
            border-radius: 12px;
            border: none;
            background-color: #EAD8CE;
            color: #1A110B;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease, transform 0.12s ease;
        }

        .btn-logout-cancel:hover {
            background-color: #DFC7BA;
        }

        .btn-logout-confirm {
            flex: 1;
            height: 50px;
            border-radius: 12px;
            border: none;
            background-color: #5C3A26;
            color: #FFFFFF;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease, transform 0.12s ease;
        }

        .btn-logout-confirm:hover {
            background-color: #462A1A;
        }

        .btn-logout-confirm:active,
        .btn-logout-cancel:active {
            transform: scale(0.98);
        }

        @media (max-width: 600px) {
            .logout-modal-card {
                padding: 36px 22px 28px;
                border-radius: 20px;
            }
            .logout-modal-title {
                font-size: 1.5rem;
            }
            .logout-modal-desc {
                font-size: 0.92rem;
                margin-bottom: 20px;
            }
            .logout-modal-actions {
                flex-direction: column;
                gap: 12px;
            }
            .btn-logout-cancel,
            .btn-logout-confirm {
                width: 100%;
                height: 46px;
            }
        }

        /* Main Content Sesuai Desain Profil Saya */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 18px 28px 28px 0;
            min-width: 0;
        }

        .page-top-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1.5px solid var(--line-soft);
            margin-bottom: 10px;
        }

        .mobile-menu-btn {
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            border: 1.5px solid var(--line-soft);
            background-color: var(--card-white);
            color: var(--text-dark);
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            cursor: pointer;
            flex-shrink: 0;
        }

        .mobile-menu-btn:hover {
            background-color: #FDE7D6;
        }

        .page-top-header h1 {
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.2px;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .page-sub-lead {
            font-size: 1.02rem;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 16px;
        }

        .profil-card {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 20px 26px;
            box-shadow: 0 4px 16px rgba(107, 68, 46, 0.06);
            margin-bottom: 18px;
        }

        .biodata-flex {
            display: flex;
            align-items: center;
            gap: 26px;
            flex-wrap: wrap;
        }

        .big-avatar-brown {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background-color: var(--brown-sidebar);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            overflow: hidden;
            flex-shrink: 0;
            user-select: none;
            box-shadow: 0 4px 12px rgba(107, 68, 46, 0.16);
        }

        .big-avatar-brown img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .biodata-table {
            border-collapse: collapse;
        }

        .biodata-table td {
            border: none;
            padding: 5px 12px 5px 0;
            font-size: 0.96rem;
            color: var(--text-dark);
        }

        .biodata-table td.label-col {
            font-weight: 700;
            width: 82px;
        }

        .stat-outer-card {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 18px 24px 24px;
            box-shadow: 0 4px 16px rgba(107, 68, 46, 0.06);
        }

        .stat-header-bar {
            background-color: #FAF0E6;
            border: 1px solid #EBD8C8;
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .stat-header-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stat-header-title i {
            color: var(--brown-sidebar);
            font-size: 1.2rem;
        }

        .semester-pill {
            background-color: #FFFFFF;
            border: 1.5px solid #D8C3B2;
            border-radius: 9px;
            padding: 5px 14px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .stat-boxes-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 720px) {
            .stat-boxes-grid {
                grid-template-columns: 1fr;
            }
        }

        .box-hadir-green {
            background-color: #9CC793;
            border: 1.5px solid #88B87E;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            color: var(--text-dark);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.1);
        }

        .box-hadir-green .mini-badge-icon {
            background-color: #E8F5E9;
            border: 2px solid #2E7D32;
            color: #2E7D32;
        }

        .box-absen-tan {
            background-color: #D4B49D;
            border: 1.5px solid #C29F86;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            color: var(--text-dark);
            box-shadow: 0 4px 12px rgba(107, 68, 46, 0.1);
        }

        .box-absen-tan .mini-badge-icon {
            background-color: #FDECEA;
            border: 2px solid #8C4A32;
            color: #8C4A32;
        }

        .mini-badge-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
            font-size: 1rem;
            font-weight: 700;
        }

        .big-stat-pct {
            font-size: 1.9rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 3px;
            color: var(--text-dark);
        }

        .stat-desc-lbl {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        /* Responsif Sidebar & Konten Sama Seperti Admin Dashboard */
        @media (max-width: 900px) {
            body {
                display: block;
                gap: 0;
            }

            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                min-height: 100vh;
                width: 268px;
                min-width: 268px;
                border-radius: 0 22px 22px 0;
                transform: translateX(-105%);
                overflow-y: auto;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-close-mobile {
                display: inline-flex;
            }

            .main-content {
                width: 100%;
                padding: 14px 16px 26px;
            }

            .mobile-menu-btn {
                display: inline-flex;
            }

            .page-top-header h1 {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 560px) {
            .main-content {
                padding: 12px 12px 24px;
            }

            .page-top-header h1 {
                font-size: 1.05rem;
            }

            .profil-card,
            .stat-outer-card {
                padding: 16px;
                border-radius: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="studentSidebar">
        <div class="sidebar-top">
            <div class="sidebar-header-row">
                <a href="student_dashboard.php" class="sidebar-brand">
                    <i class="bi bi-calendar2-check"></i>
                    <span>Absensia</span>
                </a>
                <button type="button" class="sidebar-close-mobile" id="closeSidebarBtn" aria-label="Tutup menu">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="sidebar-profile">
                <div class="avatar-display-box <?= $hasAvatar ? 'has-photo' : '' ?>" title="Foto profil diatur di Dashboard">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto Profil" id="sidebarAvatarImg">
                    <?php else: ?>
                        <i class="bi bi-person-fill" id="sidebarAvatarIcon"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?= htmlspecialchars($student['name'] ?? 'Siswa', ENT_QUOTES, 'UTF-8') ?></div>
                <span class="kelas-badge" title="<?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-mortarboard-fill"></i>
                    <span><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>

            <nav class="sidebar-menu">
                <a href="student_dashboard.php" class="menu-item"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                <a href="student_profil.php" class="menu-item active"><i class="bi bi-person"></i><span>Profil Saya</span></a>
                <a href="student_ajukan.php" class="menu-item"><i class="bi bi-send"></i><span>Ajukan Ketidakhadiran</span></a>
                <a href="student_riwayat.php" class="menu-item"><i class="bi bi-clock"></i><span>Riwayat Absen</span></a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <button type="button" id="openLogoutModalBtn" class="logout-link">
                <i class="bi bi-door-open-fill"></i><span>Log Out</span>
            </button>
        </div>
    </aside>

    <!-- Modal Konfirmasi Log Out Sama Seperti Admin Dashboard -->
    <div class="logout-modal-backdrop" id="logoutModal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
        <div class="logout-modal-card">
            <button type="button" class="logout-modal-close" id="closeLogoutModalBtn" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>

            <div class="logout-door-art" aria-hidden="true">
                <i class="bi bi-door-open-fill"></i>
                <span class="logout-door-badge"><i class="bi bi-arrow-up-left-circle"></i></span>
            </div>

            <h2 class="logout-modal-title" id="logoutModalTitle">Yakin ingin keluar?</h2>
            <p class="logout-modal-desc">Kamu akan kembali ke halaman login.</p>

            <form method="POST" action="logout.php" class="logout-modal-actions">
                <input type="hidden" name="from" value="student_profil.php">
                <button type="button" class="btn-logout-cancel" id="cancelLogoutModalBtn">
                    <i class="bi bi-x-circle"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" name="confirm_logout" class="btn-logout-confirm">
                    <i class="bi bi-arrow-right-circle"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>

    <main class="main-content">
        <div class="page-top-header">
            <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i>
            </button>
            <h1>PROFIL SAYA</h1>
        </div>
        <p class="page-sub-lead">Berikut adalah informasi profil Anda.</p>

        <div class="profil-card">
            <div class="biodata-flex">
                <div class="big-avatar-brown" title="Foto profil diatur di Dashboard">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Profil">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>

                <table class="biodata-table">
                    <tr>
                        <td class="label-col">Nama</td>
                        <td>: <strong><?= htmlspecialchars($student['name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong></td>
                    </tr>
                    <tr>
                        <td class="label-col">Kelas</td>
                        <td>: <strong><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?></strong></td>
                    </tr>
                    <tr>
                        <td class="label-col">Email</td>
                        <td>: <strong><?= htmlspecialchars($student['email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="stat-outer-card">
            <div class="stat-header-bar">
                <div class="stat-header-title">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span>Statistik Kehadiran</span>
                </div>
                <span class="semester-pill">Semester Ganjil 2026/2027</span>
            </div>

            <div class="stat-boxes-grid">
                <div class="box-hadir-green">
                    <div class="mini-badge-icon"><i class="bi bi-calendar-check"></i></div>
                    <div class="big-stat-pct"><?= $persenHadir ?>%</div>
                    <div class="stat-desc-lbl">Kehadiran</div>
                </div>

                <div class="box-absen-tan">
                    <div class="mini-badge-icon"><i class="bi bi-calendar-x"></i></div>
                    <div class="big-stat-pct"><?= $persenAbsen ?>%</div>
                    <div class="stat-desc-lbl">Ketidakhadiran</div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Drawer Sidebar untuk HP Sama Seperti Admin Dashboard
        (function () {
            const sidebar = document.getElementById('studentSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const openBtn = document.getElementById('openSidebarBtn');
            const closeBtn = document.getElementById('closeSidebarBtn');

            function openDrawer() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('open');
                backdrop.classList.add('show');
                document.body.classList.add('drawer-open');
            }

            function closeDrawer() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('open');
                backdrop.classList.remove('show');
                document.body.classList.remove('drawer-open');
            }

            if (openBtn) openBtn.addEventListener('click', openDrawer);
            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            if (backdrop) backdrop.addEventListener('click', closeDrawer);

            window.addEventListener('resize', function () {
                if (window.innerWidth > 900) {
                    closeDrawer();
                }
            });
        })();

        // Modal Konfirmasi Log Out Sama Seperti Admin Dashboard
        (function () {
            const logoutModal = document.getElementById('logoutModal');
            const openLogoutBtn = document.getElementById('openLogoutModalBtn');
            const closeLogoutBtn = document.getElementById('closeLogoutModalBtn');
            const cancelLogoutBtn = document.getElementById('cancelLogoutModalBtn');

            function openLogoutModal() {
                if (!logoutModal) return;
                logoutModal.classList.add('show');
            }

            function closeLogoutModal() {
                if (!logoutModal) return;
                logoutModal.classList.remove('show');
            }

            if (openLogoutBtn) openLogoutBtn.addEventListener('click', openLogoutModal);
            if (closeLogoutBtn) closeLogoutBtn.addEventListener('click', closeLogoutModal);
            if (cancelLogoutBtn) cancelLogoutBtn.addEventListener('click', closeLogoutModal);

            if (logoutModal) {
                logoutModal.addEventListener('click', function (e) {
                    if (e.target === logoutModal) closeLogoutModal();
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && logoutModal && logoutModal.classList.contains('show')) {
                    closeLogoutModal();
                }
            });
        })();
    </script>

</body>
</html>