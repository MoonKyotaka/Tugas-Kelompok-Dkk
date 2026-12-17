<?php
require_once 'config.php';
requireLogin('student');

$userId = (int)$_SESSION['user_id'];

// Ambil data profil siswa
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$student = $stmtUser->fetch(PDO::FETCH_ASSOC);

// Ambil kelas yang didaftarkan saat registrasi (mendukung variasi nama kolom jika ada)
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

// Avatar hanya mengikuti data di database (diatur dari dashboard/profil, tidak bisa diubah di halaman ini)
$uploadDir = __DIR__ . '/uploads/';
$avatarFile = !empty($student['avatar']) ? basename((string)$student['avatar']) : '';
$hasAvatar = $avatarFile !== '' && file_exists($uploadDir . $avatarFile);
$avatarUrl = $hasAvatar ? 'uploads/' . rawurlencode($avatarFile) . '?v=' . time() : '';

// Ambil daftar riwayat ketidakhadiran milik siswa yang sedang login
$stmtRiwayat = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? ORDER BY tanggal DESC, id DESC");
$stmtRiwayat->execute([$userId]);
$riwayatList = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);

$totalData = count($riwayatList);
$perTabel = 10;

// Pecah riwayat menjadi kelompok masing-masing 10 baris dan pad setiap tabel agar selalu 10 baris penuh
$rawChunks = $totalData > 0 ? array_chunk($riwayatList, $perTabel) : [[]];
$chunks = [];
foreach ($rawChunks as $chunk) {
    $chunks[] = array_pad($chunk, $perTabel, null);
}
$jumlahTabel = count($chunks);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Ketidakhadiran - Absensia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <style>
        :root {
            --brown-sidebar: #6B442E;
            --brown-btn: #6B442E;
            --brown-menu-active: #8C6750;
            --bg-cream: #F9ECE2;
            --card-white: #FFFFFF;
            --surface-soft: #FFFDFB;
            --line-soft: #E8D5C6;
            --table-border: #EFE4DC;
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

        /* Avatar statis: tidak dapat diubah di halaman ini */
        .avatar-static-badge {
            width: 104px;
            height: 104px;
            border-radius: 50%;
            background-color: transparent;
            color: #FFFFFF;
            border: 2.5px solid #FFFFFF;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            overflow: hidden;
            user-select: none;
            pointer-events: none;
        }

        .avatar-static-badge img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .avatar-static-badge i.bi-person-fill {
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

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px 30px 32px 0;
            min-width: 0;
        }

        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1.5px solid var(--line-soft);
            margin-bottom: 18px;
        }

        .page-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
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

        .page-header h1 {
            font-size: 1.65rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--text-dark);
            letter-spacing: -0.2px;
            line-height: 1.25;
            margin-bottom: 4px;
        }

        .page-header p {
            font-size: 0.94rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        .summary-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            color: var(--text-dark);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(107, 68, 46, 0.05);
        }

        .summary-pill i {
            color: var(--brown-sidebar);
            font-size: 0.95rem;
        }

        /* Bar Pilihan Tabel (Tabel 1, Tabel 2, dst.) */
        .table-switcher-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }

        .table-tabs {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .table-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 12px;
            border: 1.5px solid var(--line-soft);
            background-color: var(--card-white);
            color: var(--text-dark);
            font-size: 0.86rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(107, 68, 46, 0.05);
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
        }

        .table-tab-btn:hover {
            background-color: #FCF5EF;
            border-color: #D7BFA9;
        }

        .table-tab-btn.active {
            background-color: var(--brown-btn);
            border-color: var(--brown-btn);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(107, 68, 46, 0.18);
        }

        .table-range-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-muted);
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            padding: 6px 14px;
            border-radius: 999px;
        }

        /* Panel Tabel Aktif Saja (Tidak Memanjang ke Bawah) */
        .table-panel {
            display: none;
        }

        .table-panel.active {
            display: block;
        }

        /* Kartu Tabel Putih Modern & Clean */
        .riwayat-card {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 18px;
            overflow-x: auto;
            box-shadow: 0 10px 28px rgba(107, 68, 46, 0.07);
        }

        .riwayat-table {
            width: 100%;
            min-width: 660px;
            background-color: var(--card-white);
            border-collapse: collapse;
            text-align: center;
        }

        .riwayat-table thead {
            background-color: var(--card-white);
            border-bottom: 2px solid var(--line-soft);
        }

        .riwayat-table th {
            padding: 15px 18px;
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--text-dark);
            background-color: var(--card-white);
            text-align: center;
            letter-spacing: 0.1px;
        }

        .riwayat-table td {
            height: 52px;
            padding: 12px 18px;
            font-size: 0.89rem;
            font-weight: 500;
            color: var(--text-dark);
            background-color: var(--card-white);
            vertical-align: middle;
            text-align: center;
            transition: background-color 0.15s ease;
        }

        .riwayat-table tbody tr:not(:last-child) td {
            border-bottom: 1px solid var(--table-border);
        }

        .riwayat-table tbody tr:hover td {
            background-color: #FCF7F3;
        }

        .riwayat-table th:not(:last-child),
        .riwayat-table td:not(:last-child) {
            border-right: 1px solid var(--table-border);
        }

        .row-no {
            font-weight: 700;
            color: var(--text-dark);
        }

        .empty-dash {
            color: #A68B7B;
            font-weight: 600;
        }

        .jenis-tag {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background-color: #F9ECE2;
            color: var(--brown-sidebar);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .badge-diterima {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-width: 122px;
            background-color: #E3F6E8;
            border: 1px solid #B7E4C3;
            color: #1B5E20;
            padding: 6px 15px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .badge-diterima i {
            font-size: 0.98rem;
            line-height: 1;
        }

        .badge-menunggu-siswa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-width: 122px;
            background-color: #FFF4D6;
            border: 1px solid #F3D58D;
            color: #7A5200;
            padding: 6px 15px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .badge-menunggu-siswa i {
            font-size: 0.95rem;
            line-height: 1;
        }

        .badge-ditolak-siswa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-width: 122px;
            background-color: #FDE4E1;
            border: 1px solid #F7B9B2;
            color: #9F1C14;
            padding: 6px 15px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .badge-ditolak-siswa i {
            font-size: 0.98rem;
            line-height: 1;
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

            .page-header h1 {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 560px) {
            .main-content {
                padding: 12px 12px 24px;
            }

            .page-header h1 {
                font-size: 1.05rem;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar Siswa (Seragam dengan Admin Dashboard, Avatar Terkunci) -->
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
                <div class="avatar-static-badge" aria-label="Foto Profil Siswa">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto Profil">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?= htmlspecialchars($student['name'] ?? 'Siswa', ENT_QUOTES, 'UTF-8') ?></div>
                <span class="kelas-badge" title="<?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-mortarboard-fill"></i>
                    <span><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>

            <nav class="sidebar-menu">
                <a href="student_dashboard.php" class="menu-item">
                    <i class="bi bi-house-door"></i>
                    <span>Dashboard</span>
                </a>
                <a href="student_profil.php" class="menu-item">
                    <i class="bi bi-person"></i>
                    <span>Profil Saya</span>
                </a>
                <a href="student_ajukan.php" class="menu-item">
                    <i class="bi bi-send"></i>
                    <span>Ajukan Ketidakhadiran</span>
                </a>
                <a href="student_riwayat.php" class="menu-item active">
                    <i class="bi bi-clock"></i>
                    <span>Riwayat Ketidakhadiran</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <button type="button" id="openLogoutModalBtn" class="logout-link">
                <i class="bi bi-door-open-fill"></i>
                <span>Log Out</span>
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
                <input type="hidden" name="from" value="student_riwayat.php">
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

    <!-- Konten Utama -->
    <main class="main-content">
        <div class="page-header">
            <div class="page-header-left">
                <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1>RIWAYAT KETIDAKHADIRAN</h1>
                    <p>Lihat riwayat ketidakhadiran Anda di sini.</p>
                </div>
            </div>
            <div class="summary-pill">
                <i class="bi bi-journal-check"></i>
                <span>Total Pengajuan: <?= (int)$totalData ?></span>
            </div>
        </div>

        <div class="table-switcher-bar">
            <div class="table-tabs" role="tablist" aria-label="Pilih Tabel Riwayat">
                <?php foreach ($chunks as $tableIdx => $chunkRows): ?>
                    <?php
                        $noTabel = $tableIdx + 1;
                        $startNo = ($tableIdx * $perTabel) + 1;
                        $endNo = $startNo + $perTabel - 1;
                    ?>
                    <button
                        type="button"
                        class="table-tab-btn <?= $tableIdx === 0 ? 'active' : '' ?>"
                        role="tab"
                        aria-selected="<?= $tableIdx === 0 ? 'true' : 'false' ?>"
                        data-target="table-panel-<?= $noTabel ?>"
                        data-range="Menampilkan No. <?= $startNo ?> – <?= $endNo ?> (Tabel <?= $noTabel ?> dari <?= $jumlahTabel ?>)"
                    >
                        <i class="bi bi-table"></i>
                        <span>Tabel <?= $noTabel ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <span class="table-range-label" id="activeTableRangeLabel">
                Menampilkan No. 1 – <?= $perTabel ?> (Tabel 1 dari <?= $jumlahTabel ?>)
            </span>
        </div>

        <?php foreach ($chunks as $tableIdx => $chunkRows): ?>
            <?php
                $noTabel = $tableIdx + 1;
                $startNo = ($tableIdx * $perTabel) + 1;
            ?>
            <div
                class="table-panel <?= $tableIdx === 0 ? 'active' : '' ?>"
                id="table-panel-<?= $noTabel ?>"
                role="tabpanel"
            >
                <div class="riwayat-card">
                    <table class="riwayat-table">
                        <thead>
                            <tr>
                                <th style="width: 72px;">No</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Keterangan</th>
                                <th style="width: 190px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($chunkRows as $i => $row): ?>
                                <?php $nomorUrut = $startNo + $i; ?>
                                <?php if (is_array($row)): ?>
                                    <?php
                                        $status = $row['status'] ?? 'Menunggu';
                                        $tanggalFormatted = !empty($row['tanggal']) ? date('j/n/Y', strtotime((string)$row['tanggal'])) : '-';
                                        $jenisVal = trim((string)($row['jenis'] ?? ''));
                                        $ketVal = trim((string)($row['keterangan'] ?? ''));
                                    ?>
                                    <tr>
                                        <td class="row-no"><?= $nomorUrut ?></td>
                                        <td><?= htmlspecialchars($tanggalFormatted, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if ($jenisVal !== ''): ?>
                                                <span class="jenis-tag"><?= htmlspecialchars($jenisVal, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php else: ?>
                                                <span class="empty-dash">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ketVal !== ''): ?>
                                                <?= htmlspecialchars($ketVal, ENT_QUOTES, 'UTF-8') ?>
                                            <?php else: ?>
                                                <span class="empty-dash">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($status === 'Disetujui'): ?>
                                                <span class="badge-diterima"><i class="bi bi-check-circle"></i> Diterima</span>
                                            <?php elseif ($status === 'Ditolak'): ?>
                                                <span class="badge-ditolak-siswa"><i class="bi bi-x-circle"></i> Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge-menunggu-siswa"><i class="bi bi-clock"></i> Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td class="row-no"><?= $nomorUrut ?></td>
                                        <td><span class="empty-dash">-</span></td>
                                        <td><span class="empty-dash">-</span></td>
                                        <td><span class="empty-dash">-</span></td>
                                        <td><span class="empty-dash">-</span></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </main>

    <script>
        (function () {
            // Drawer Sidebar untuk HP Sama Seperti Admin Dashboard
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

            // Switcher Tab Tabel Riwayat
            const tabButtons = document.querySelectorAll('.table-tab-btn');
            const tablePanels = document.querySelectorAll('.table-panel');
            const rangeLabel = document.getElementById('activeTableRangeLabel');

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const rangeText = this.getAttribute('data-range');

                    tabButtons.forEach((b) => {
                        b.classList.remove('active');
                        b.setAttribute('aria-selected', 'false');
                    });
                    tablePanels.forEach((panel) => {
                        panel.classList.remove('active');
                    });

                    this.classList.add('active');
                    this.setAttribute('aria-selected', 'true');

                    const targetPanel = document.getElementById(targetId);
                    if (targetPanel) {
                        targetPanel.classList.add('active');
                    }
                    if (rangeLabel && rangeText) {
                        rangeLabel.textContent = rangeText;
                    }
                });
            });

            // Modal Konfirmasi Log Out Sama Seperti Admin Dashboard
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