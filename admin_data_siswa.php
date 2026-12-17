<?php
require_once 'config.php';
requireLogin('admin');

$adminId = (int)$_SESSION['user_id'];
$stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtAdmin->execute([$adminId]);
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

$sukses = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_siswa'])) {
    $nama  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $kelas = trim($_POST['kelas'] ?? 'X RPL III');
    $pass  = $_POST['password'] ?? 'siswa123';

    if (empty($nama) || empty($email) || empty($kelas)) {
        $error = "Nama, email, dan kelas wajib diisi!";
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $error = "Email tersebut sudah terdaftar!";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, kelas, password, role) VALUES (?, ?, ?, ?, 'student')");
            $stmt->execute([$nama, $email, $kelas, $hash]);
            $sukses = "Siswa baru berhasil ditambahkan!";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_siswa'])) {
    $idEdit = (int)($_POST['id_siswa'] ?? 0);
    $nama   = trim($_POST['name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $kelas  = trim($_POST['kelas'] ?? '');
    $pass   = $_POST['password'] ?? '';

    if ($idEdit <= 0 || empty($nama) || empty($email) || empty($kelas)) {
        $error = "Data edit tidak lengkap!";
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $cek->execute([$email, $idEdit]);
        if ($cek->fetch()) {
            $error = "Email sudah digunakan oleh akun lain!";
        } else {
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, kelas = ?, password = ? WHERE id = ? AND role = 'student'");
                $stmt->execute([$nama, $email, $kelas, $hash, $idEdit]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, kelas = ? WHERE id = ? AND role = 'student'");
                $stmt->execute([$nama, $email, $kelas, $idEdit]);
            }
            $sukses = "Data siswa berhasil diperbarui!";
        }
    }
}

if (isset($_GET['hapus'])) {
    $idHapus = (int)$_GET['hapus'];
    try {
        $pdo->prepare("DELETE FROM absensi WHERE user_id = ?")->execute([$idHapus]);
    } catch (Throwable $e) {
        // Abaikan jika tabel absensi belum ada
    }
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$idHapus]);
    $sukses = "Data siswa berhasil dihapus.";
}

$stmtSiswa = $pdo->query("SELECT id, name, email, kelas FROM users WHERE role = 'student' ORDER BY id ASC");
$rawSiswa = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);

// Hitung persentase ketidakhadiran dari tabel absensi jika tersedia
$absenStats = [];
try {
    $stmtAbsen = $pdo->query("
        SELECT user_id,
               COUNT(*) AS total_hari,
               SUM(CASE WHEN LOWER(COALESCE(status, keterangan, '')) IN ('alpha','alpa','a','sakit','s','izin','i') THEN 1 ELSE 0 END) AS total_absen
        FROM absensi
        GROUP BY user_id
    ");
    foreach ($stmtAbsen->fetchAll(PDO::FETCH_ASSOC) as $rowAbsen) {
        $uid = (int)$rowAbsen['user_id'];
        $totalHari = (int)($rowAbsen['total_hari'] ?? 0);
        $totalAbsen = (int)($rowAbsen['total_absen'] ?? 0);
        $absenStats[$uid] = $totalHari > 0 ? round(($totalAbsen / $totalHari) * 100) . '%' : '';
    }
} catch (Throwable $e) {
    $absenStats = [];
}

$kelasList = [];
$daftarSiswa = [];
foreach ($rawSiswa as $s) {
    $kl = trim((string)($s['kelas'] ?? ''));
    if ($kl !== '' && !in_array($kl, $kelasList, true)) {
        $kelasList[] = $kl;
    }
    $uid = (int)$s['id'];
    $daftarSiswa[] = [
        'id' => $uid,
        'name' => (string)($s['name'] ?? ''),
        'email' => (string)($s['email'] ?? ''),
        'kelas' => $kl,
        'persentase' => $absenStats[$uid] ?? ''
    ];
}
sort($kelasList);

$defaultKelas = in_array('X RPL III', $kelasList, true) ? 'X RPL III' : 'ALL';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Absensia</title>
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
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            color: #2B211B;
            min-height: 100vh;
            display: flex;
            gap: 24px;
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

        /* Sidebar Persis admin_dashboard.php */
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
            text-decoration: none;
            color: #FFFFFF;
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
            transition: transform 0.18s ease, border-color 0.18s ease;
        }

        .avatar-trigger-btn:hover {
            transform: scale(1.03);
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

        /* Bagian Log Out Sama Seperti student_dashboard.php */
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

        /* Modal Konfirmasi Log Out Sama Seperti student_dashboard.php */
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
            padding: 28px 36px 32px 10px;
            min-width: 0;
        }

        .page-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
        }

        .page-top-left {
            display: flex;
            align-items: center;
            gap: 12px;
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

        .page-title {
            font-size: 2rem;
            font-weight: 800;
            color: #2B211B;
            letter-spacing: -0.3px;
        }

        .btn-tambah-data {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #5C3824;
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            padding: 12px 22px;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 3px 8px rgba(92, 56, 36, 0.18);
            transition: background-color 0.18s ease, transform 0.15s ease;
        }

        .btn-tambah-data:hover {
            background-color: #462919;
            transform: translateY(-1px);
        }

        .section-divider {
            border: none;
            border-top: 1.5px solid #E5D3C5;
            margin: 16px 0;
        }

        /* Filter & Search Bar */
        .filter-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin: 16px 0;
        }

        .search-wrapper {
            position: relative;
            width: 470px;
            max-width: 100%;
        }

        .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #7A5C4A;
            font-size: 1rem;
            pointer-events: none;
        }

        .search-input-box {
            width: 100%;
            height: 44px;
            padding: 0 16px 0 40px;
            border-radius: 8px;
            border: 1.5px solid #DFCBB9;
            background-color: #FFFFFF;
            color: #2B211B;
            font-size: 0.92rem;
            font-weight: 500;
            outline: none;
            box-shadow: 0 2px 6px rgba(92, 56, 36, 0.06);
        }

        .search-input-box::placeholder {
            color: #B6A498;
        }

        .search-input-box:focus {
            border-color: #5C3824;
        }

        .kelas-select-box {
            height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            border: 1.5px solid #DFCBB9;
            background-color: #FFFFFF;
            color: #2B211B;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            outline: none;
            box-shadow: 0 2px 6px rgba(92, 56, 36, 0.06);
        }

        .kelas-select-box:focus {
            border-color: #5C3824;
        }

        /* Alert */
        .alert-box {
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 14px;
        }
        .alert-success {
            background-color: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #C8E6C9;
        }
        .alert-error {
            background-color: #FDECEA;
            color: #C62828;
            border: 1px solid #F5C2C0;
        }

        /* Table Card */
        .table-container {
            margin-top: 14px;
            background-color: #FFFFFF;
            border: 1.5px solid #C9B5A6;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(92, 56, 36, 0.06);
        }

        table.siswa-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.siswa-table thead th {
            background-color: #FFFFFF;
            color: #1F1916;
            font-size: 0.95rem;
            font-weight: 700;
            padding: 15px 14px;
            border-bottom: 1.5px solid #D8C5B6;
            border-right: 1.5px solid #E6D6C9;
            text-align: center;
        }

        table.siswa-table thead th:last-child {
            border-right: none;
        }

        table.siswa-table tbody td {
            height: 48px;
            padding: 8px 16px;
            font-size: 0.92rem;
            font-weight: 700;
            color: #1F1916;
            border-bottom: 1.5px solid #E6D6C9;
            border-right: 1.5px solid #E6D6C9;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        table.siswa-table tbody td:last-child {
            border-right: none;
        }

        table.siswa-table tbody tr:last-child td {
            border-bottom: none;
        }

        .col-no {
            width: 72px;
            text-align: center;
        }

        .col-nama {
            width: 24%;
            text-align: left;
        }

        .col-email {
            width: 25%;
            text-align: left;
        }

        .col-persen {
            width: 21%;
            text-align: center;
        }

        .col-aksi {
            width: 17%;
            text-align: center;
        }

        .aksi-group {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
        }

        .btn-icon-edit {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            border: none;
            background-color: #6B442E;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-icon-edit:hover {
            background-color: #4E3020;
        }

        .btn-icon-delete {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            border: none;
            background-color: #D92B2B;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-icon-delete:hover {
            background-color: #B51E1E;
        }

        /* Footer & Pagination */
        .table-footer-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 14px;
        }

        .showing-info {
            font-size: 0.92rem;
            font-weight: 700;
            color: #1F1916;
            font-style: italic;
        }

        .pagination-group {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .page-btn {
            min-width: 36px;
            height: 36px;
            padding: 0 10px;
            border-radius: 7px;
            border: none;
            background-color: #EBD8C8;
            color: #2B211B;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .page-btn:hover:not(:disabled) {
            background-color: #DEC3AD;
        }

        .page-btn.active {
            background-color: #5C3824;
            color: #FFFFFF;
        }

        .page-btn:disabled {
            opacity: 0.55;
            cursor: default;
        }

        /* Modal */
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.45);
            z-index: 3000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-backdrop.show {
            display: flex;
        }

        .modal-box {
            background-color: #FFFFFF;
            width: 100%;
            max-width: 420px;
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.2);
        }

        .modal-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #2B211B;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 13px;
        }

        .form-group label {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #5C3824;
            margin-bottom: 5px;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1.5px solid #DFCBB9;
            font-size: 0.9rem;
            color: #2B211B;
            outline: none;
        }

        .form-control:focus {
            border-color: #5C3824;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }

        .btn-batal {
            padding: 10px 18px;
            border-radius: 10px;
            border: none;
            background-color: #EFE2D7;
            color: #2B211B;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-simpan {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            background-color: #5C3824;
            color: #FFFFFF;
            font-weight: 700;
            cursor: pointer;
        }

        /* Responsif Sidebar Tablet & HP (<= 900px) */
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

            .mobile-menu-btn {
                display: inline-flex;
            }

            .main-content {
                width: 100%;
                padding: 16px 16px 26px;
            }

            .page-title {
                font-size: 1.5rem;
            }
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

            <div class="sidebar-profile">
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
            </div>

            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                <a href="admin_data_siswa.php" class="menu-item active"><i class="bi bi-clipboard"></i><span>Data Siswa</span></a>
                <a href="admin_input_absen.php" class="menu-item"><i class="bi bi-calendar2-check"></i><span>Input Ketidakhadiran</span></a>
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

    <!-- Modal Konfirmasi Log Out Sama Seperti student_dashboard.php -->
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
                <input type="hidden" name="from" value="admin_data_siswa.php">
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
        <div class="page-top-bar">
            <div class="page-top-left">
                <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">Data Siswa</h1>
            </div>
            <button type="button" class="btn-tambah-data" id="btnOpenTambah">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Data</span>
            </button>
        </div>

        <hr class="section-divider">

        <div class="filter-row">
            <div class="search-wrapper">
                <i class="bi bi-search"></i>
                <input
                    type="text"
                    id="searchInput"
                    class="search-input-box"
                    placeholder="Cari nama siswa..."
                    autocomplete="off"
                >
            </div>

            <select id="kelasFilter" class="kelas-select-box" aria-label="Filter Kelas">
                <option value="ALL" <?= $defaultKelas === 'ALL' ? 'selected' : '' ?>>Semua Kelas</option>
                <?php foreach ($kelasList as $kl): ?>
                    <option value="<?= htmlspecialchars($kl) ?>" <?= $defaultKelas === $kl ? 'selected' : '' ?>>
                        <?= htmlspecialchars($kl) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <hr class="section-divider">

        <?php if ($sukses !== ''): ?>
            <div class="alert-box alert-success"><?= htmlspecialchars($sukses) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-box alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table class="siswa-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-nama">Nama Siswa</th>
                        <th class="col-email">Email</th>
                        <th class="col-persen">Persentase<br>Ketidakhadiran</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="siswaTableBody"></tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="showing-info" id="showingInfo">Menampilkan 0-0 dari 0 data</div>
            <div class="pagination-group" id="paginationControls"></div>
        </div>
    </main>

    <!-- Modal Tambah Siswa -->
    <div class="modal-backdrop" id="modalTambah">
        <div class="modal-box">
            <div class="modal-title">Tambah Data Siswa</div>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Siswa</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Ahmad Mudzaki" required>
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <input type="text" name="kelas" class="form-control" value="<?= htmlspecialchars($defaultKelas !== 'ALL' ? $defaultKelas : 'X RPL III') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="contoh@gmail.com" required>
                </div>
                <div class="form-group">
                    <label>Password Awal</label>
                    <input type="text" name="password" class="form-control" value="siswa123" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-batal" id="btnCloseTambah">Batal</button>
                    <button type="submit" name="tambah_siswa" class="btn-simpan">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Siswa -->
    <div class="modal-backdrop" id="modalEdit">
        <div class="modal-box">
            <div class="modal-title">Edit Data Siswa</div>
            <form method="POST">
                <input type="hidden" name="id_siswa" id="editIdSiswa">
                <div class="form-group">
                    <label>Nama Siswa</label>
                    <input type="text" name="name" id="editNamaSiswa" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <input type="text" name="kelas" id="editKelasSiswa" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="editEmailSiswa" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="text" name="password" class="form-control" placeholder="Masukkan password baru...">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-batal" id="btnCloseEdit">Batal</button>
                    <button type="submit" name="edit_siswa" class="btn-simpan">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Drawer Sidebar untuk HP
        (function () {
            const sidebar = document.getElementById('adminSidebar');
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

        // Modal Konfirmasi Log Out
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

        (function () {
            const allStudents = <?= json_encode($daftarSiswa, JSON_UNESCAPED_UNICODE) ?>;
            const ROWS_PER_PAGE = 8;

            let currentPage = 1;

            const searchInput = document.getElementById('searchInput');
            const kelasFilter = document.getElementById('kelasFilter');
            const tableBody = document.getElementById('siswaTableBody');
            const showingInfo = document.getElementById('showingInfo');
            const paginationControls = document.getElementById('paginationControls');

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function getFilteredStudents() {
                const keyword = searchInput.value.trim().toLowerCase();
                const selectedKelas = kelasFilter.value;

                return allStudents.filter((item) => {
                    const matchKelas = selectedKelas === 'ALL' || item.kelas === selectedKelas;
                    const matchKeyword = keyword === '' ||
                        item.name.toLowerCase().includes(keyword) ||
                        item.email.toLowerCase().includes(keyword);
                    return matchKelas && matchKeyword;
                });
            }

            function renderTable() {
                const filtered = getFilteredStudents();
                const totalItems = filtered.length;
                const totalPages = Math.max(1, Math.ceil(totalItems / ROWS_PER_PAGE));

                if (currentPage > totalPages) {
                    currentPage = totalPages;
                }

                const startIndex = (currentPage - 1) * ROWS_PER_PAGE;
                const pageItems = filtered.slice(startIndex, startIndex + ROWS_PER_PAGE);

                let html = '';
                for (let i = 0; i < ROWS_PER_PAGE; i++) {
                    const rowNum = startIndex + i + 1;
                    const student = pageItems[i];

                    if (student) {
                        const safeName = escapeHtml(student.name);
                        const safeEmail = escapeHtml(student.email);
                        const safeKelas = escapeHtml(student.kelas);
                        const safePersen = escapeHtml(student.persentase);
                        const id = Number(student.id);

                        html += `
                            <tr>
                                <td class="col-no">${rowNum}</td>
                                <td class="col-nama">${safeName}</td>
                                <td class="col-email">${safeEmail}</td>
                                <td class="col-persen">${safePersen}</td>
                                <td class="col-aksi">
                                    <div class="aksi-group">
                                        <button
                                            type="button"
                                            class="btn-icon-edit btn-edit-trigger"
                                            title="Edit Siswa"
                                            data-id="${id}"
                                            data-name="${safeName}"
                                            data-email="${safeEmail}"
                                            data-kelas="${safeKelas}"
                                        >
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <a
                                            href="admin_data_siswa.php?hapus=${id}"
                                            class="btn-icon-delete"
                                            title="Hapus Siswa"
                                            onclick="return confirm('Yakin ingin menghapus data siswa ini?')"
                                        >
                                            <i class="bi bi-trash3-fill"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        `;
                    } else {
                        html += `
                            <tr>
                                <td class="col-no">${i + 1}</td>
                                <td class="col-nama"></td>
                                <td class="col-email"></td>
                                <td class="col-persen"></td>
                                <td class="col-aksi"></td>
                            </tr>
                        `;
                    }
                }

                tableBody.innerHTML = html;

                if (totalItems === 0) {
                    showingInfo.textContent = 'Menampilkan 0-0 dari 0 data';
                } else {
                    const showStart = startIndex + 1;
                    const showEnd = startIndex + pageItems.length;
                    showingInfo.textContent = `Menampilkan ${showStart}-${showEnd} dari ${totalItems} data`;
                }

                renderPagination(totalPages);
                bindEditButtons();
            }

            function renderPagination(totalPages) {
                let buttonsHtml = '';

                for (let p = 1; p <= totalPages; p++) {
                    if (totalPages > 5 && p > 2 && p < totalPages) {
                        if (p === 3) {
                            buttonsHtml += `<button type="button" class="page-btn" disabled>...</button>`;
                        }
                        continue;
                    }
                    const activeClass = p === currentPage ? 'active' : '';
                    buttonsHtml += `<button type="button" class="page-btn ${activeClass}" data-page="${p}">${p}</button>`;
                }

                const nextDisabled = currentPage >= totalPages ? 'disabled' : '';
                buttonsHtml += `
                    <button type="button" class="page-btn" id="btnNextPage" ${nextDisabled} aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                `;

                paginationControls.innerHTML = buttonsHtml;

                paginationControls.querySelectorAll('[data-page]').forEach((btn) => {
                    btn.addEventListener('click', function () {
                        currentPage = Number(this.getAttribute('data-page'));
                        renderTable();
                    });
                });

                const nextBtn = document.getElementById('btnNextPage');
                if (nextBtn) {
                    nextBtn.addEventListener('click', function () {
                        if (currentPage < totalPages) {
                            currentPage += 1;
                            renderTable();
                        }
                    });
                }
            }

            // Modal Tambah
            const modalTambah = document.getElementById('modalTambah');
            document.getElementById('btnOpenTambah').addEventListener('click', () => {
                modalTambah.classList.add('show');
            });
            document.getElementById('btnCloseTambah').addEventListener('click', () => {
                modalTambah.classList.remove('show');
            });
            modalTambah.addEventListener('click', (e) => {
                if (e.target === modalTambah) modalTambah.classList.remove('show');
            });

            // Modal Edit
            const modalEdit = document.getElementById('modalEdit');
            const editIdSiswa = document.getElementById('editIdSiswa');
            const editNamaSiswa = document.getElementById('editNamaSiswa');
            const editKelasSiswa = document.getElementById('editKelasSiswa');
            const editEmailSiswa = document.getElementById('editEmailSiswa');

            function bindEditButtons() {
                document.querySelectorAll('.btn-edit-trigger').forEach((btn) => {
                    btn.addEventListener('click', function () {
                        editIdSiswa.value = this.getAttribute('data-id');
                        editNamaSiswa.value = this.getAttribute('data-name');
                        editKelasSiswa.value = this.getAttribute('data-kelas');
                        editEmailSiswa.value = this.getAttribute('data-email');
                        modalEdit.classList.add('show');
                    });
                });
            }

            document.getElementById('btnCloseEdit').addEventListener('click', () => {
                modalEdit.classList.remove('show');
            });
            modalEdit.addEventListener('click', (e) => {
                if (e.target === modalEdit) modalEdit.classList.remove('show');
            });

            // Event Searching & Filter Kelas
            searchInput.addEventListener('input', () => {
                currentPage = 1;
                renderTable();
            });

            kelasFilter.addEventListener('change', () => {
                currentPage = 1;
                renderTable();
            });

            renderTable();
        })();
    </script>
</body>
</html>