<?php
require_once 'config.php';
requireLogin('admin');

$adminId = (int)$_SESSION['user_id'];

// Pastikan kolom avatar tersedia di tabel users jika belum ada
try {
    $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL DEFAULT NULL");
    }
} catch (Throwable $e) {
    // Abaikan jika tidak diizinkan ALTER TABLE
}

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

$avatarMsg = '';
$avatarErr = '';

// Handler simpan foto hasil crop (base64 PNG)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_avatar_crop'])) {
    $croppedData = $_POST['cropped_image'] ?? '';
    if (preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $croppedData)) {
        $base64 = substr($croppedData, strpos($croppedData, ',') + 1);
        $binary = base64_decode($base64, true);

        if ($binary !== false && strlen($binary) <= 5 * 1024 * 1024) {
            $stmtOld = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
            $stmtOld->execute([$adminId]);
            $oldAvatar = $stmtOld->fetchColumn();

            $fileName = 'avatar_admin_' . $adminId . '_' . time() . '.png';
            $targetPath = $uploadDir . $fileName;

            if (file_put_contents($targetPath, $binary) !== false) {
                $stmtUpd = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmtUpd->execute([$fileName, $adminId]);

                if ($oldAvatar && file_exists($uploadDir . basename((string)$oldAvatar))) {
                    @unlink($uploadDir . basename((string)$oldAvatar));
                }
                $avatarMsg = "Foto profil berhasil diperbarui.";
            } else {
                $avatarErr = "Gagal menyimpan file gambar ke folder uploads.";
            }
        } else {
            $avatarErr = "Ukuran gambar terlalu besar atau format tidak valid.";
        }
    } else {
        $avatarErr = "Silakan pilih dan atur gambar terlebih dahulu.";
    }
}

// Handler hapus foto avatar -> kembali ke ikon avatar semula
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_avatar'])) {
    $stmtOld = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
    $stmtOld->execute([$adminId]);
    $oldAvatar = $stmtOld->fetchColumn();

    $stmtDel = $pdo->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
    $stmtDel->execute([$adminId]);

    if ($oldAvatar && file_exists($uploadDir . basename((string)$oldAvatar))) {
        @unlink($uploadDir . basename((string)$oldAvatar));
    }
    $avatarMsg = "Foto profil dihapus, kembali ke ikon avatar standar.";
}

// Handler update status konfirmasi absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['absensi_id'], $_POST['aksi_status'])) {
    $id     = (int)$_POST['absensi_id'];
    $status = $_POST['aksi_status'] === 'Disetujui' ? 'Disetujui' : 'Ditolak';

    $stmt = $pdo->prepare("UPDATE absensi SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    $redirectFilter = $_POST['filter_aktif'] ?? 'Semua';
    $allowedFilters = ['Semua', 'Menunggu', 'Disetujui', 'Ditolak'];
    if (!in_array($redirectFilter, $allowedFilters, true)) {
        $redirectFilter = 'Semua';
    }

    header("Location: admin_konfirmasi.php?filter=" . urlencode($redirectFilter));
    exit;
}

// Ambil data profil admin terbaru
$stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtAdmin->execute([$adminId]);
$admin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

// Ambil kelas yang didaftarkan saat registrasi (mendukung variasi nama kolom jika ada)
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

$hasAvatar = !empty($admin['avatar']) && file_exists($uploadDir . basename((string)$admin['avatar']));
$avatarUrl = $hasAvatar ? 'uploads/' . rawurlencode(basename((string)$admin['avatar'])) . '?v=' . time() : '';

$filter   = $_GET['filter'] ?? 'Semua';
$whereSql = "";
$params   = [];
if (in_array($filter, ['Menunggu', 'Disetujui', 'Ditolak'], true)) {
    $whereSql = "WHERE a.status = ?";
    $params[] = $filter;
}

$cntSemua     = (int)$pdo->query("SELECT COUNT(*) FROM absensi")->fetchColumn();
$cntMenunggu  = (int)$pdo->query("SELECT COUNT(*) FROM absensi WHERE status = 'Menunggu'")->fetchColumn();
$cntDisetujui = (int)$pdo->query("SELECT COUNT(*) FROM absensi WHERE status = 'Disetujui'")->fetchColumn();
$cntDitolak   = (int)$pdo->query("SELECT COUNT(*) FROM absensi WHERE status = 'Ditolak'")->fetchColumn();

$sql = "SELECT a.*, u.name AS nama_siswa, u.kelas
        FROM absensi a
        JOIN users u ON a.user_id = u.id
        $whereSql
        ORDER BY a.id DESC";
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$listAbsensi = $stmtList->fetchAll(PDO::FETCH_ASSOC);

// Maksimal 8 baris per tabel
$maxPerTable = 8;
$chunksAbsensi = !empty($listAbsensi) ? array_chunk($listAbsensi, $maxPerTable) : [];
$totalTables = count($chunksAbsensi);

$detailData = null;
if (isset($_GET['detail'])) {
    $stmtDet = $pdo->prepare("SELECT a.*, u.name AS nama_siswa, u.kelas FROM absensi a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
    $stmtDet->execute([(int)$_GET['detail']]);
    $detailData = $stmtDet->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Absen - Absensia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
            font-family: 'Poppins', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-cream);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            gap: 24px;
            overflow-x: hidden;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Sidebar Persis Dashboard */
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
        }

        .sidebar-top {
            display: flex;
            flex-direction: column;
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
            padding: 4px 8px 18px;
            margin-bottom: 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.16);
        }

        .sidebar-brand i {
            font-size: 1.5rem;
            line-height: 1;
        }

        .sidebar-profile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 18px 8px 20px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.16);
        }

        .avatar-trigger-btn {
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
            font-size: 4.5rem;
            line-height: 1;
            color: #FFFFFF;
        }

        .avatar-hover-hint {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            background: rgba(34, 18, 9, 0.6);
            color: #FFFFFF;
            font-size: 0.72rem;
            font-weight: 700;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            opacity: 0;
            transition: opacity 0.18s ease;
        }

        .avatar-trigger-btn:hover .avatar-hover-hint {
            opacity: 1;
        }

        .profile-name {
            font-size: 1.18rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.3;
            margin-bottom: 7px;
            word-break: break-word;
        }

        .kelas-badge {
            display: inline-block;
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

        /* Main Content */
        .main-content {
            flex: 1;
            background-color: var(--bg-cream);
            padding: 24px 34px 30px 10px;
            min-width: 0;
        }

        .page-header-wrap {
            padding-bottom: 12px;
            border-bottom: 1.5px solid #E5D1C1;
            margin-bottom: 10px;
        }

        .page-header-wrap h1 {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .page-subtitle {
            font-size: 0.9rem;
            font-weight: 500;
            color: #5C4638;
            margin-bottom: 18px;
        }

        .toast-banner {
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toast-ok {
            background-color: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #C8E6C9;
        }

        .toast-err {
            background-color: #FDECEA;
            color: #C62828;
            border: 1px solid #F5C2C0;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .tab-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 148px;
            height: 42px;
            padding: 0 18px;
            border-radius: 10px;
            background-color: var(--card-white);
            border: 1.5px solid #DFCBB9;
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            box-shadow: 0 2px 6px rgba(107, 73, 52, 0.04);
            transition: background-color 0.16s ease, border-color 0.16s ease;
        }

        .tab-pill:hover {
            background-color: #FBF1E7;
            border-color: #C8AF9B;
        }

        .tab-pill.active {
            background-color: #F2DFCE;
            border-color: #D2B7A1;
            color: var(--text-dark);
        }

        /* Table Card Tanpa Garis Grid */
        .table-card {
            background-color: var(--card-white);
            border: 1.5px solid #E5D3C4;
            border-radius: 16px;
            padding: 4px 10px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(107, 73, 52, 0.05);
        }

        table.konfirmasi-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.konfirmasi-table thead th {
            background-color: transparent;
            color: #5E4738;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            padding: 14px 14px;
            border: none;
            border-bottom: 1.5px solid #EFE2D7;
            text-align: center;
        }

        table.konfirmasi-table tbody td {
            padding: 12px 14px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #241710;
            border: none;
            border-bottom: 1px solid #F4EAE1;
            text-align: center;
            vertical-align: middle;
        }

        table.konfirmasi-table tbody tr:last-child td {
            border-bottom: none;
        }

        table.konfirmasi-table tbody tr:hover td {
            background-color: #FCF7F2;
        }

        .col-no {
            width: 64px;
            color: #6F5849 !important;
            font-weight: 600 !important;
        }

        .col-nama {
            text-align: left !important;
            padding-left: 18px !important;
            font-weight: 600 !important;
            color: #1F140E !important;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 102px;
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .status-menunggu {
            background-color: #FFF394;
            color: #C84B22;
        }

        .status-disetujui {
            background-color: #E3F6E8;
            color: #1E7E34;
        }

        .status-ditolak {
            background-color: #FDECEA;
            color: #C62828;
        }

        .btn-detail {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background-color: #5C3824;
            color: #FFFFFF;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            transition: background-color 0.16s ease, transform 0.12s ease;
        }

        .btn-detail:hover {
            background-color: #462919;
            transform: translateY(-1px);
        }

        /* Baris Bawah Ringkas: Info & Switch Tabel (Maks 8 Baris/Tabel) */
        .table-bottom-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .table-meta-info {
            font-size: 0.84rem;
            font-weight: 600;
            color: #5C4638;
        }

        .table-switch-group {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .table-switch-btn {
            height: 34px;
            padding: 0 13px;
            border-radius: 8px;
            border: 1.5px solid #DFCBB9;
            background-color: var(--card-white);
            color: var(--text-dark);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .table-switch-btn:hover:not(:disabled) {
            background-color: #F2DFCE;
        }

        .table-switch-btn.active {
            background-color: #5C3824;
            border-color: #5C3824;
            color: #FFFFFF;
        }

        .table-switch-btn:disabled {
            opacity: 0.5;
            cursor: default;
        }

        /* Modal Detail */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background-color: rgba(24, 14, 8, 0.52);
            backdrop-filter: blur(3px);
            z-index: 3000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-box {
            width: 100%;
            max-width: 440px;
            background-color: var(--card-white);
            border: 1.5px solid #DFCBB9;
            border-radius: 18px;
            padding: 22px 24px;
            box-shadow: 0 16px 36px rgba(34, 18, 9, 0.22);
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 12px;
            border-bottom: 1px solid #EFE2D7;
            margin-bottom: 16px;
        }

        .modal-header h3 {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--text-dark);
        }

        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: var(--bg-cream);
            color: #5C3824;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            font-weight: 700;
        }

        .modal-close:hover {
            background-color: #EBD8C8;
        }

        .detail-grid {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 16px;
        }

        .detail-field {
            font-size: 0.88rem;
            font-weight: 500;
            color: #241710;
            background-color: #FCF7F2;
            border-radius: 9px;
            padding: 9px 12px;
        }

        .detail-field strong {
            font-weight: 700;
            color: #5C3824;
            margin-right: 4px;
        }

        .proof-label {
            font-size: 0.86rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .proof-box {
            width: 100%;
            min-height: 170px;
            max-height: 240px;
            border-radius: 12px;
            border: 1.5px dashed #D8C3B2;
            background-color: #FCF7F2;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 18px;
            color: #8D7463;
            font-size: 2.4rem;
        }

        .proof-box img {
            width: 100%;
            height: 100%;
            max-height: 240px;
            object-fit: contain;
            display: block;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
        }

        .btn-approve {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            border: none;
            background-color: #2E7D32;
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-approve:hover {
            background-color: #236327;
        }

        .btn-reject {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            border: none;
            background-color: #C62828;
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-reject:hover {
            background-color: #A41E1E;
        }

        /* Modal Crop & Kelola Avatar */
        .avatar-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(24, 14, 8, 0.56);
            backdrop-filter: blur(4px);
            z-index: 4000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .avatar-modal-backdrop.show {
            display: flex;
        }

        .avatar-modal-card {
            width: 100%;
            max-width: 430px;
            background: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 20px;
            padding: 22px 24px;
            box-shadow: 0 18px 40px rgba(34, 18, 9, 0.24);
        }

        .avatar-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .avatar-modal-header h3 {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--text-dark);
        }

        .avatar-close-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: var(--bg-cream);
            color: var(--brown-sidebar);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
        }

        .crop-stage-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            margin-bottom: 16px;
        }

        .crop-viewport {
            position: relative;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: var(--bg-cream);
            border: 3px solid var(--brown-sidebar);
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(107, 68, 46, 0.16);
            cursor: grab;
            touch-action: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .crop-viewport.dragging {
            cursor: grabbing;
        }

        .crop-preview-img {
            position: absolute;
            user-select: none;
            -webkit-user-drag: none;
            max-width: none;
            transform-origin: center center;
        }

        .crop-empty-icon {
            font-size: 6.5rem;
            color: var(--brown-sidebar);
            line-height: 1;
        }

        .zoom-control-row {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FCF2E8;
            border: 1px solid var(--line-soft);
            border-radius: 12px;
            padding: 10px 14px;
        }

        .zoom-control-row i {
            color: var(--brown-sidebar);
            font-size: 1rem;
        }

        .zoom-slider {
            flex: 1;
            accent-color: var(--brown-sidebar);
            cursor: pointer;
        }

        .zoom-value {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--text-dark);
            min-width: 42px;
            text-align: right;
        }

        .avatar-action-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-av-outline {
            flex: 1;
            min-width: 130px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid var(--line-soft);
            background: var(--card-white);
            color: var(--text-dark);
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
        }

        .btn-av-outline:hover {
            background: var(--bg-cream);
        }

        .btn-av-danger {
            flex: 1;
            min-width: 130px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid #F5C2C0;
            background: #FDECEA;
            color: #C62828;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
        }

        .btn-av-danger:hover {
            background: #C62828;
            color: #FFFFFF;
            border-color: #C62828;
        }

        .btn-av-primary {
            width: 100%;
            margin-top: 10px;
            padding: 11px 16px;
            border-radius: 12px;
            border: none;
            background: var(--brown-btn);
            color: #FFFFFF;
            font-size: 0.9rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-av-primary:hover {
            background: #533320;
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
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-top">
            <a href="admin_dashboard.php" class="sidebar-brand">
                <i class="bi bi-calendar2-check"></i>
                <span>Absensia</span>
            </a>

            <div class="sidebar-profile">
                <button type="button" class="avatar-trigger-btn <?= $hasAvatar ? 'has-photo' : '' ?>" id="openAvatarModalBtn" title="Klik untuk ubah atau hapus foto profil">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto Profil" id="sidebarAvatarImg">
                    <?php else: ?>
                        <i class="bi bi-person-fill" id="sidebarAvatarIcon"></i>
                    <?php endif; ?>
                    <span class="avatar-hover-hint">
                        <i class="bi bi-camera-fill"></i>
                        <span>Ubah Foto</span>
                    </span>
                </button>
                <div class="profile-name"><?= htmlspecialchars($admin['name'] ?? 'Salsabila', ENT_QUOTES, 'UTF-8') ?></div>
                <span class="kelas-badge" title="<?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                <a href="admin_data_siswa.php" class="menu-item"><i class="bi bi-clipboard"></i><span>Data Siswa</span></a>
                <a href="admin_input_absen.php" class="menu-item"><i class="bi bi-calendar2-check"></i><span>Input Ketidakhadiran</span></a>
                <a href="admin_konfirmasi.php" class="menu-item active"><i class="bi bi-check2-square"></i><span>Konfirmasi Absen</span></a>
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
                <input type="hidden" name="from" value="admin_konfirmasi.php">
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
            <h1>Konfirmasi Absen</h1>
        </div>
        <p class="page-subtitle">Periksa dan konfirmasi ajuan ketidakhadiran dari siswa.</p>

        <?php if ($avatarMsg !== ''): ?>
            <div class="toast-banner toast-ok"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($avatarMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($avatarErr !== ''): ?>
            <div class="toast-banner toast-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($avatarErr, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="filter-tabs">
            <a href="admin_konfirmasi.php?filter=Semua" class="tab-pill <?= $filter === 'Semua' ? 'active' : '' ?>">Semua (<?= $cntSemua ?>)</a>
            <a href="admin_konfirmasi.php?filter=Menunggu" class="tab-pill <?= $filter === 'Menunggu' ? 'active' : '' ?>">Menunggu (<?= $cntMenunggu ?>)</a>
            <a href="admin_konfirmasi.php?filter=Disetujui" class="tab-pill <?= $filter === 'Disetujui' ? 'active' : '' ?>">Disetujui (<?= $cntDisetujui ?>)</a>
            <a href="admin_konfirmasi.php?filter=Ditolak" class="tab-pill <?= $filter === 'Ditolak' ? 'active' : '' ?>">Ditolak (<?= $cntDitolak ?>)</a>
        </div>

        <div class="table-card">
            <table class="konfirmasi-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-nama">Nama Siswa</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($chunksAbsensi)): ?>
                        <tr>
                            <td colspan="7" style="padding: 26px; color:#7A6A60;">Belum ada data pengajuan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($chunksAbsensi as $chunkIdx => $chunkRows): ?>
                            <?php $startNo = ($chunkIdx * $maxPerTable) + 1; ?>
                            <?php foreach ($chunkRows as $i => $row): ?>
                                <?php
                                    $badgeClass = 'status-menunggu';
                                    if ($row['status'] === 'Disetujui') $badgeClass = 'status-disetujui';
                                    if ($row['status'] === 'Ditolak') $badgeClass = 'status-ditolak';
                                ?>
                                <tr class="absen-table-group" data-group="<?= $chunkIdx ?>" style="<?= $chunkIdx === 0 ? '' : 'display:none;' ?>">
                                    <td class="col-no"><?= $startNo + $i ?></td>
                                    <td class="col-nama"><?= htmlspecialchars($row['nama_siswa']) ?></td>
                                    <td><?= htmlspecialchars($row['jenis']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                    <td><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                                    <td><span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                    <td>
                                        <a href="admin_konfirmasi.php?filter=<?= urlencode($filter) ?>&detail=<?= (int)$row['id'] ?>" class="btn-detail">
                                            <i class="bi bi-eye"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalTables > 0): ?>
            <div class="table-bottom-strip">
                <div class="table-meta-info" id="tableMetaInfo">
                    Tabel 1 dari <?= $totalTables ?> (Maks. 8 baris/tabel)
                </div>

                <?php if ($totalTables > 1): ?>
                    <div class="table-switch-group">
                        <button type="button" class="table-switch-btn" id="btnPrevTable" disabled>
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <?php for ($t = 0; $t < $totalTables; $t++): ?>
                            <button
                                type="button"
                                class="table-switch-btn <?= $t === 0 ? 'active' : '' ?>"
                                data-target-group="<?= $t ?>"
                            >
                                Tabel <?= $t + 1 ?>
                            </button>
                        <?php endfor; ?>
                        <button type="button" class="table-switch-btn" id="btnNextTable">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php if ($detailData): ?>
        <div class="modal-overlay">
            <div class="modal-box">
                <div class="modal-header">
                    <h3>Detail Pengajuan</h3>
                    <a href="admin_konfirmasi.php?filter=<?= urlencode($filter) ?>" class="modal-close" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>

                <div class="detail-grid">
                    <div class="detail-field"><strong>Nama:</strong> <?= htmlspecialchars($detailData['nama_siswa']) ?></div>
                    <?php if (!empty($detailData['kelas'])): ?>
                        <div class="detail-field"><strong>Kelas:</strong> <?= htmlspecialchars($detailData['kelas']) ?></div>
                    <?php endif; ?>
                    <div class="detail-field"><strong>Jenis:</strong> <?= htmlspecialchars($detailData['jenis']) ?></div>
                    <div class="detail-field"><strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($detailData['tanggal'])) ?></div>
                    <div class="detail-field"><strong>Keterangan:</strong> <?= htmlspecialchars($detailData['keterangan'] ?: '-') ?></div>
                </div>

                <div class="proof-label">Bukti Foto</div>
                <div class="proof-box">
                    <?php if (!empty($detailData['bukti']) && file_exists($uploadDir . basename((string)$detailData['bukti']))): ?>
                        <img src="uploads/<?= htmlspecialchars(basename((string)$detailData['bukti']), ENT_QUOTES, 'UTF-8') ?>" alt="Bukti Foto">
                    <?php else: ?>
                        <i class="bi bi-image"></i>
                    <?php endif; ?>
                </div>

                <form method="POST" action="admin_konfirmasi.php" class="modal-actions">
                    <input type="hidden" name="absensi_id" value="<?= (int)$detailData['id'] ?>">
                    <input type="hidden" name="filter_aktif" value="<?= htmlspecialchars($filter) ?>">
                    <button type="submit" name="aksi_status" value="Disetujui" class="btn-approve">
                        <i class="bi bi-check-lg"></i>
                        <span>Disetujui</span>
                    </button>
                    <button type="submit" name="aksi_status" value="Ditolak" class="btn-reject">
                        <i class="bi bi-x-lg"></i>
                        <span>Ditolak</span>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Modal Crop & Kelola Avatar -->
    <div class="avatar-modal-backdrop" id="avatarModal">
        <div class="avatar-modal-card">
            <div class="avatar-modal-header">
                <h3>Kelola Foto Profil</h3>
                <button type="button" class="avatar-close-btn" id="closeAvatarModalBtn" aria-label="Tutup">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="crop-stage-wrap">
                <div class="crop-viewport" id="cropViewport">
                    <i class="bi bi-person-fill crop-empty-icon" id="cropPlaceholderIcon"></i>
                    <img id="cropSourceImg" class="crop-preview-img" alt="Pratinjau Crop" style="display:none;">
                </div>

                <div class="zoom-control-row" id="zoomControlRow" style="display:none;">
                    <i class="bi bi-zoom-out"></i>
                    <input type="range" id="zoomSlider" class="zoom-slider" min="1" max="3" step="0.02" value="1">
                    <i class="bi bi-zoom-in"></i>
                    <span class="zoom-value" id="zoomValueText">100%</span>
                </div>
            </div>

            <input type="file" id="avatarFileInput" accept="image/png,image/jpeg,image/jpg,image/webp" style="display:none;">

            <div class="avatar-action-grid">
                <button type="button" class="btn-av-outline" id="btnPilihGambar">
                    <i class="bi bi-upload"></i> Pilih Gambar
                </button>

                <?php if ($hasAvatar): ?>
                    <form method="POST" style="flex:1; min-width:130px; margin:0;" onsubmit="return confirm('Hapus foto profil dan kembalikan ke ikon avatar?');">
                        <button type="submit" name="hapus_avatar" class="btn-av-danger" style="width:100%;">
                            <i class="bi bi-trash3"></i> Hapus Foto
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <form method="POST" id="saveCropForm" style="display:none;">
                <input type="hidden" name="cropped_image" id="croppedImageInput">
                <button type="submit" name="simpan_avatar_crop" class="btn-av-primary">
                    <i class="bi bi-check2-circle"></i> Simpan Foto Profil
                </button>
            </form>
        </div>
    </div>

    <script>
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

        // Paginasi tabel (maksimal 8 baris/tabel)
        (function () {
            const totalTables = <?= (int)$totalTables ?>;
            if (totalTables <= 1) return;

            let activeGroup = 0;
            const rows = Array.from(document.querySelectorAll('tr.absen-table-group'));
            const groupButtons = Array.from(document.querySelectorAll('[data-target-group]'));
            const prevBtn = document.getElementById('btnPrevTable');
            const nextBtn = document.getElementById('btnNextTable');
            const metaInfo = document.getElementById('tableMetaInfo');

            function showGroup(idx) {
                activeGroup = Math.max(0, Math.min(totalTables - 1, idx));

                rows.forEach((row) => {
                    const rowGroup = Number(row.getAttribute('data-group'));
                    row.style.display = rowGroup === activeGroup ? '' : 'none';
                });

                groupButtons.forEach((btn) => {
                    const target = Number(btn.getAttribute('data-target-group'));
                    btn.classList.toggle('active', target === activeGroup);
                });

                if (prevBtn) prevBtn.disabled = activeGroup === 0;
                if (nextBtn) nextBtn.disabled = activeGroup >= totalTables - 1;
                if (metaInfo) {
                    metaInfo.textContent = `Tabel ${activeGroup + 1} dari ${totalTables} (Maks. 8 baris/tabel)`;
                }
            }

            groupButtons.forEach((btn) => {
                btn.addEventListener('click', function () {
                    showGroup(Number(this.getAttribute('data-target-group')));
                });
            });

            if (prevBtn) {
                prevBtn.addEventListener('click', () => showGroup(activeGroup - 1));
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', () => showGroup(activeGroup + 1));
            }
        })();

        // Fitur Crop & Kelola Avatar
        (function () {
            const modal = document.getElementById('avatarModal');
            const openBtn = document.getElementById('openAvatarModalBtn');
            const closeBtn = document.getElementById('closeAvatarModalBtn');
            const fileInput = document.getElementById('avatarFileInput');
            const btnPilihGambar = document.getElementById('btnPilihGambar');
            const viewport = document.getElementById('cropViewport');
            const previewImg = document.getElementById('cropSourceImg');
            const placeholderIcon = document.getElementById('cropPlaceholderIcon');
            const zoomControlRow = document.getElementById('zoomControlRow');
            const zoomSlider = document.getElementById('zoomSlider');
            const zoomValueText = document.getElementById('zoomValueText');
            const saveCropForm = document.getElementById('saveCropForm');
            const croppedImageInput = document.getElementById('croppedImageInput');

            const VIEWPORT_SIZE = 220;
            let scale = 1;
            let offsetX = 0;
            let offsetY = 0;
            let baseWidth = VIEWPORT_SIZE;
            let baseHeight = VIEWPORT_SIZE;
            let isDragging = false;
            let startX = 0;
            let startY = 0;
            let hasNewImage = false;

            const existingAvatarUrl = <?= json_encode($hasAvatar ? $avatarUrl : '') ?>;

            function applyTransform() {
                const scaledW = baseWidth * scale;
                const scaledH = baseHeight * scale;
                const maxOffsetX = Math.max(0, (scaledW - VIEWPORT_SIZE) / 2);
                const maxOffsetY = Math.max(0, (scaledH - VIEWPORT_SIZE) / 2);

                offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, offsetX));
                offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, offsetY));

                previewImg.style.width = `${scaledW}px`;
                previewImg.style.height = `${scaledH}px`;
                previewImg.style.left = `${(VIEWPORT_SIZE - scaledW) / 2 + offsetX}px`;
                previewImg.style.top = `${(VIEWPORT_SIZE - scaledH) / 2 + offsetY}px`;
            }

            function loadImageToCropper(src, isUpload) {
                const img = new Image();
                img.onload = function () {
                    const ratio = img.naturalWidth / img.naturalHeight;
                    if (ratio >= 1) {
                        baseHeight = VIEWPORT_SIZE;
                        baseWidth = VIEWPORT_SIZE * ratio;
                    } else {
                        baseWidth = VIEWPORT_SIZE;
                        baseHeight = VIEWPORT_SIZE / ratio;
                    }
                    scale = 1;
                    offsetX = 0;
                    offsetY = 0;
                    zoomSlider.value = '1';
                    zoomValueText.textContent = '100%';

                    previewImg.src = src;
                    previewImg.style.display = 'block';
                    placeholderIcon.style.display = 'none';
                    zoomControlRow.style.display = 'flex';
                    saveCropForm.style.display = isUpload ? 'block' : 'none';
                    hasNewImage = isUpload;
                    applyTransform();
                };
                img.src = src;
            }

            function openModal() {
                modal.classList.add('show');
                if (existingAvatarUrl) {
                    loadImageToCropper(existingAvatarUrl, false);
                } else {
                    previewImg.style.display = 'none';
                    placeholderIcon.style.display = 'block';
                    zoomControlRow.style.display = 'none';
                    saveCropForm.style.display = 'none';
                    hasNewImage = false;
                }
            }

            function closeModal() {
                modal.classList.remove('show');
            }

            if (openBtn) openBtn.addEventListener('click', openModal);
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeModal();
                });
            }

            if (btnPilihGambar && fileInput) {
                btnPilihGambar.addEventListener('click', () => fileInput.click());
                fileInput.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        loadImageToCropper(ev.target.result, true);
                    };
                    reader.readAsDataURL(file);
                });
            }

            if (zoomSlider) {
                zoomSlider.addEventListener('input', function () {
                    scale = parseFloat(this.value);
                    zoomValueText.textContent = `${Math.round(scale * 100)}%`;
                    applyTransform();
                });
            }

            if (viewport) {
                viewport.addEventListener('pointerdown', function (e) {
                    if (!hasNewImage) return;
                    isDragging = true;
                    viewport.classList.add('dragging');
                    startX = e.clientX - offsetX;
                    startY = e.clientY - offsetY;
                    viewport.setPointerCapture(e.pointerId);
                });

                viewport.addEventListener('pointermove', function (e) {
                    if (!isDragging) return;
                    offsetX = e.clientX - startX;
                    offsetY = e.clientY - startY;
                    applyTransform();
                });

                function stopDragging() {
                    isDragging = false;
                    viewport.classList.remove('dragging');
                }

                viewport.addEventListener('pointerup', stopDragging);
                viewport.addEventListener('pointercancel', stopDragging);
            }

            if (saveCropForm) {
                saveCropForm.addEventListener('submit', function (e) {
                    if (!hasNewImage || !previewImg.src) {
                        e.preventDefault();
                        return;
                    }

                    const outputSize = 360;
                    const ratioOut = outputSize / VIEWPORT_SIZE;
                    const canvas = document.createElement('canvas');
                    canvas.width = outputSize;
                    canvas.height = outputSize;
                    const ctx = canvas.getContext('2d');

                    const scaledW = baseWidth * scale;
                    const scaledH = baseHeight * scale;
                    const drawX = ((VIEWPORT_SIZE - scaledW) / 2 + offsetX) * ratioOut;
                    const drawY = ((VIEWPORT_SIZE - scaledH) / 2 + offsetY) * ratioOut;
                    const drawW = scaledW * ratioOut;
                    const drawH = scaledH * ratioOut;

                    ctx.clearRect(0, 0, outputSize, outputSize);
                    ctx.drawImage(previewImg, drawX, drawY, drawW, drawH);

                    croppedImageInput.value = canvas.toDataURL('image/png');
                });
            }
        })();
    </script>

</body>
</html>