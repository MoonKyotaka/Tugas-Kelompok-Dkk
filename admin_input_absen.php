<?php
require_once 'config.php';
requireLogin('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId     = (int)($_POST['user_id'] ?? 0);
    $tanggal    = $_POST['tanggal'] ?? '';
    $jenis      = $_POST['jenis'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!$userId || !$tanggal || !$jenis) {
        $error = "Nama siswa, tanggal, dan jenis ketidakhadiran wajib diisi!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO absensi (user_id, tanggal, jenis, keterangan, status) VALUES (?, ?, ?, ?, 'Disetujui')");
        if ($stmt->execute([$userId, $tanggal, $jenis, $keterangan])) {
            $success = "Data ketidakhadiran siswa berhasil disimpan!";
        } else {
            $error = "Gagal menyimpan data.";
        }
    }
}

$stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtAdmin->execute([$_SESSION['user_id']]);
$admin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

$kelasTerdaftar = '';
foreach (['kelas', 'class', 'grade'] as $colKelas) {
    if (!empty($admin[$colKelas]) && trim((string)$admin[$colKelas]) !== '') {
        $kelasTerdaftar = trim((string)$admin[$colKelas]);
        break;
    }
}
if ($kelasTerdaftar === '') {
    $kelasTerdaftar = 'KELAS TERDAFTAR';
}

$uploadDir = __DIR__ . '/uploads/';
$hasAvatar = !empty($admin['avatar']) && file_exists($uploadDir . basename((string)$admin['avatar']));
$avatarUrl = $hasAvatar ? 'uploads/' . rawurlencode(basename((string)$admin['avatar'])) . '?v=' . time() : '';

$siswaList = $pdo->query("SELECT id, name, email, kelas FROM users WHERE role = 'student' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Ketidakhadiran - Absensia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
            font-family: 'Poppins', 'Plus Jakarta Sans', 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            overflow-x: clip;
        }

        body {
            background-color: #F7ECE2;
            color: #1F140E;
            min-height: 100vh;
            display: flex;
            gap: 24px;
            line-height: 1.5;
        }

        body.drawer-open {
            overflow: hidden;
        }

        /* Backdrop Sidebar HP */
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

        /* Sidebar */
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
            text-decoration: none;
            color: #FFFFFF;
            width: 100%;
        }

        .avatar-trigger-btn {
            position: relative;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: transparent;
            color: #FFFFFF;
            border: 2px solid #FFFFFF;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            margin-bottom: 12px;
            overflow: hidden;
            box-shadow: none;
            transition: transform 0.18s ease, border-color 0.18s ease;
        }

        .avatar-trigger-btn.has-photo {
            background-color: transparent;
            border: 2.5px solid #FFFFFF;
            box-shadow: none;
        }

        .avatar-trigger-btn:hover {
            transform: scale(1.03);
            background-color: transparent;
            border-color: #FFFFFF;
        }

        .avatar-trigger-btn img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .avatar-trigger-btn i.bi-person-fill {
            font-size: 4.2rem;
            line-height: 1;
            color: #FFFFFF;
        }

        .profile-name {
            font-size: 1.12rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.3;
            margin-bottom: 7px;
            max-width: 100%;
            overflow-wrap: anywhere;
            word-break: break-word;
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

        /* Bagian Log Out Sama Seperti admin_dashboard.php */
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

        /* Modal Konfirmasi Log Out Sama Seperti admin_dashboard.php */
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
        }

        @media (max-width: 600px) {
            .logout-modal-card {
                padding: 36px 22px 28px;
                border-radius: 20px;
            }
            .logout-modal-title {
                font-size: 1.5rem;
            }
            .logout-modal-actions {
                flex-direction: column;
                gap: 12px;
            }
            .btn-logout-cancel,
            .btn-logout-confirm {
                width: 100%;
            }
        }

        /* Main Content */
        .main-content {
            flex: 1;
            background-color: #F7ECE2;
            padding: 24px 34px 34px 10px;
            min-width: 0;
        }

        .page-header-wrap {
            padding-bottom: 12px;
            border-bottom: 1.5px solid #E5D1C1;
            margin-bottom: 10px;
        }

        .page-header-wrap h1 {
            font-size: 28px;
            font-weight: 800;
            color: #2B1A10;
            letter-spacing: -0.2px;
            line-height: 1.2;
        }

        .page-subtitle {
            font-size: 14px;
            font-weight: 700;
            color: #1F140E;
            margin-bottom: 18px;
        }

        .alert-banner {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 700;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-ok {
            background-color: #E8F5E9;
            color: #1B5E20;
            border: 1px solid #C8E6C9;
        }

        .alert-err {
            background-color: #FDECEA;
            color: #B71C1C;
            border: 1px solid #F5C2C0;
        }

        /* Kartu Form Putih */
        .input-form-card {
            background-color: #FFFDFB;
            border: 1.5px solid #DFCBB9;
            border-radius: 16px;
            padding: 22px 26px;
            box-shadow: 0 3px 10px rgba(107, 73, 52, 0.05);
        }

        .form-group-block {
            margin-bottom: 16px;
        }

        .form-group-block label.field-label {
            display: block;
            font-size: 15px;
            font-weight: 800;
            color: #1F140E;
            margin-bottom: 8px;
        }

        .select-wrap {
            position: relative;
        }

        .form-control-clean {
            width: 100%;
            height: 46px;
            padding: 0 42px 0 16px;
            border-radius: 10px;
            border: 1.5px solid #DFCBB9;
            background-color: #FFFFFF;
            color: #1F140E;
            font-size: 0.92rem;
            font-weight: 600;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .form-control-clean:focus {
            border-color: #5C3824;
            box-shadow: 0 0 0 3px rgba(92, 56, 36, 0.09);
        }

        select.form-control-clean {
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
        }

        select.form-control-clean.is-placeholder {
            color: #C2B0A3;
        }

        .form-control-clean::placeholder {
            color: #C2B0A3;
            font-weight: 600;
        }

        .form-control-clean[readonly] {
            background-color: #FFFFFF;
            cursor: default;
        }

        .select-chevron {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8D796B;
            font-size: 1.05rem;
            pointer-events: none;
        }

        /* Input Tanggal dengan Placeholder */
        .date-input-wrap {
            position: relative;
            width: 100%;
            height: 46px;
        }

        .date-display-layer {
            position: absolute;
            inset: 0;
            padding: 0 42px 0 14px;
            border-radius: 10px;
            border: 1.5px solid #DFCBB9;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            gap: 12px;
            pointer-events: none;
            z-index: 1;
        }

        .date-display-layer .bi-clipboard-fill {
            font-size: 1.35rem;
            color: #3A261B;
            flex-shrink: 0;
        }

        .date-display-text {
            font-size: 0.92rem;
            font-weight: 600;
            color: #C2B0A3;
        }

        .date-display-text.has-value {
            color: #1F140E;
        }

        .date-right-icon {
            margin-left: auto;
            color: #5C3824;
            font-size: 1rem;
        }

        input[type="date"].date-native-overlay {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 46px;
            border-radius: 10px;
            border: 1.5px solid transparent;
            background: transparent;
            color: transparent;
            cursor: pointer;
            padding: 0 14px;
            outline: none;
        }

        input[type="date"].date-native-overlay::-webkit-calendar-picker-indicator {
            opacity: 0;
            width: 36px;
            height: 36px;
            cursor: pointer;
        }

        input[type="date"].date-native-overlay:focus + .date-display-layer,
        .date-input-wrap:hover .date-display-layer {
            border-color: #5C3824;
        }

        /* Radio Button Sejajar Rapi */
        .radio-row {
            display: flex;
            align-items: center;
            gap: 72px;
            padding: 4px 0 2px;
            flex-wrap: wrap;
        }

        .radio-option {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
            font-weight: 700;
            color: #1F140E;
            cursor: pointer;
            user-select: none;
        }

        .radio-option input[type="radio"] {
            appearance: none;
            -webkit-appearance: none;
            width: 19px;
            height: 19px;
            border-radius: 50%;
            border: 1.8px solid #3A261B;
            background-color: #FFFFFF;
            display: grid;
            place-content: center;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }

        .radio-option input[type="radio"]::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 50%;
            transform: scale(0);
            transition: transform 0.15s ease-in-out;
            background-color: #5C3824;
        }

        .radio-option input[type="radio"]:checked {
            border-color: #5C3824;
        }

        .radio-option input[type="radio"]:checked::before {
            transform: scale(1);
        }

        /* Tombol Simpan Data Lebar Penuh */
        .btn-save-full {
            width: 100%;
            height: 46px;
            margin-top: 8px;
            background-color: #5C3824;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 3px 8px rgba(92, 56, 36, 0.16);
            transition: background-color 0.18s ease, transform 0.14s ease;
        }

        .btn-save-full:hover {
            background-color: #462919;
        }

        .btn-save-full:active {
            transform: scale(0.99);
        }

        .btn-save-full i {
            font-size: 1.05rem;
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-top">
            <div class="sidebar-header-row">
                <a href="admin_dashboard.php" class="sidebar-brand">
                    <i class="bi bi-calendar2-check"></i>
                    <span>Absensia</span>
                </a>
                <button type="button" class="sidebar-close-mobile" id="closeSidebarBtn" aria-label="Tutup menu">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <a href="admin_profil.php" class="sidebar-profile">
                <div class="avatar-trigger-btn <?= $hasAvatar ? 'has-photo' : '' ?>">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto Profil">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?= htmlspecialchars($admin['name'] ?? 'Salsabila', ENT_QUOTES, 'UTF-8') ?></div>
                <span class="kelas-badge" title="<?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-mortarboard-fill"></i>
                    <span><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </a>

            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                <a href="admin_data_siswa.php" class="menu-item"><i class="bi bi-clipboard"></i><span>Data Siswa</span></a>
                <a href="admin_input_absen.php" class="menu-item active"><i class="bi bi-calendar2-check"></i><span>Input Ketidakhadiran</span></a>
                <a href="admin_konfirmasi.php" class="menu-item"><i class="bi bi-check2-square"></i><span>Konfirmasi Absen</span></a>
                <a href="admin_laporan.php" class="menu-item"><i class="bi bi-clipboard-data"></i><span>Laporan Rekap</span></a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <button type="button" id="openLogoutModalBtn" class="logout-link">
                <i class="bi bi-door-open-fill"></i><span>Log Out</span>
            </button>
        </div>
    </aside>

    <!-- Modal Konfirmasi Log Out Sama Seperti admin_dashboard.php -->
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
                <input type="hidden" name="from" value="admin_input_absen.php">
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
        <div class="page-header-wrap">
            <h1>Input Ketidakhadiran</h1>
        </div>
        <p class="page-subtitle">Masukkan data ketidakhadiran siswa secara langsung.</p>

        <?php if ($success): ?>
            <div class="alert-banner alert-ok">
                <i class="bi bi-check-circle-fill"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-banner alert-err">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="input-form-card">
            <form method="POST" action="admin_input_absen.php" id="formInputAbsen">
                <div class="form-group-block">
                    <label class="field-label" for="selectSiswa">Nama Siswa</label>
                    <div class="select-wrap">
                        <select name="user_id" id="selectSiswa" class="form-control-clean is-placeholder" required onchange="isiEmailSiswa()">
                            <option value="" data-email="">Pilih nama siswa</option>
                            <?php foreach ($siswaList as $s): ?>
                                <option value="<?= (int)$s['id'] ?>" data-email="<?= htmlspecialchars($s['email']) ?>">
                                    <?= htmlspecialchars($s['name']) ?><?= !empty($s['kelas']) ? ' (' . htmlspecialchars($s['kelas']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <i class="bi bi-chevron-down select-chevron"></i>
                    </div>
                </div>

                <div class="form-group-block">
                    <label class="field-label" for="inputEmailSiswa">Email</label>
                    <input type="email" id="inputEmailSiswa" class="form-control-clean" placeholder="Masukkan email siswa" readonly>
                </div>

                <div class="form-group-block">
                    <label class="field-label" for="inputTanggalAbsen">Tanggal Ketidakhadiran</label>
                    <div class="date-input-wrap">
                        <input type="date" name="tanggal" id="inputTanggalAbsen" class="date-native-overlay" required>
                        <div class="date-display-layer" id="dateDisplayLayer">
                            <i class="bi bi-clipboard-fill"></i>
                            <span class="date-display-text" id="dateDisplayText">Pilih tanggal</span>
                            <i class="bi bi-calendar-plus date-right-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group-block">
                    <label class="field-label">Jenis Ketidakhadiran</label>
                    <div class="radio-row">
                        <label class="radio-option">
                            <input type="radio" name="jenis" value="Sakit" required>
                            <span>Sakit</span>
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="jenis" value="Izin">
                            <span>Izin</span>
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="jenis" value="Alpa">
                            <span>Alpa</span>
                        </label>
                    </div>
                </div>

                <div class="form-group-block">
                    <label class="field-label" for="inputKeterangan">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" id="inputKeterangan" class="form-control-clean" placeholder="Masukkan keterangan..">
                </div>

                <button type="submit" class="btn-save-full">
                    <i class="bi bi-box-arrow-in-down"></i>
                    <span>Simpan Data</span>
                </button>
            </form>
        </div>
    </main>

    <script>
        // Drawer Sidebar untuk HP
        (function () {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const closeBtn = document.getElementById('closeSidebarBtn');

            function closeDrawer() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('open');
                backdrop.classList.remove('show');
                document.body.classList.remove('drawer-open');
            }

            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            if (backdrop) backdrop.addEventListener('click', closeDrawer);

            window.addEventListener('resize', function () {
                if (window.innerWidth > 900) {
                    closeDrawer();
                }
            });
        })();

        // Modal Konfirmasi Log Out Sama Seperti admin_dashboard.php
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

        function isiEmailSiswa() {
            const select = document.getElementById('selectSiswa');
            const selectedOption = select.options[select.selectedIndex];
            const emailVal = selectedOption ? (selectedOption.getAttribute('data-email') || '') : '';
            document.getElementById('inputEmailSiswa').value = emailVal;

            if (select.value) {
                select.classList.remove('is-placeholder');
            } else {
                select.classList.add('is-placeholder');
            }
        }

        (function () {
            const dateInput = document.getElementById('inputTanggalAbsen');
            const dateDisplayText = document.getElementById('dateDisplayText');

            function formatTanggalIndo(isoDate) {
                if (!isoDate) return '';
                const parts = isoDate.split('-');
                if (parts.length !== 3) return isoDate;
                const bulan = [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                ];
                const idx = parseInt(parts[1], 10) - 1;
                const namaBulan = bulan[idx] || parts[1];
                return `${parseInt(parts[2], 10)} ${namaBulan} ${parts[0]}`;
            }

            function sinkronTanggal() {
                if (dateInput.value) {
                    dateDisplayText.textContent = formatTanggalIndo(dateInput.value);
                    dateDisplayText.classList.add('has-value');
                } else {
                    dateDisplayText.textContent = 'Pilih tanggal';
                    dateDisplayText.classList.remove('has-value');
                }
            }

            dateInput.addEventListener('change', sinkronTanggal);
            dateInput.addEventListener('input', sinkronTanggal);
            sinkronTanggal();
        })();
    </script>
</body>
</html>