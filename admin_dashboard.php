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

// Handler simpan foto hasil crop (base64 PNG/JPEG)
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

// Bulan aktif saat ini
$bulanAktif = date('Y-m');

// Jumlah pengajuan menunggu konfirmasi untuk ikon lonceng
$jmlPending = (int)$pdo->query("SELECT COUNT(*) FROM absensi WHERE status = 'Menunggu'")->fetchColumn();

// Total siswa
$totalSiswa = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

// Total ketidakhadiran yang disetujui pada bulan berjalan
$stmtBulanIni = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE status = 'Disetujui' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmtBulanIni->execute([$bulanAktif]);
$totalKetidakhadiran = (int)$stmtBulanIni->fetchColumn();

// Persentase absen bulan berjalan
$hariEfektifBulan = 20;
$totalSlotBulan = max(1, $totalSiswa * $hariEfektifBulan);
$persenAbsen = $totalSiswa > 0 ? round(($totalKetidakhadiran / $totalSlotBulan) * 100, 1) : 0;

// Grafik kehadiran 6 bulan terakhir
$labelsBulan = [];
$dataHadir = [];
$namaBulan = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
];

$baseTimestamp = strtotime($bulanAktif . '-01');

for ($i = 5; $i >= 0; $i--) {
    $tsBulan = strtotime("-{$i} months", $baseTimestamp);
    $ym = date('Y-m', $tsBulan);
    $m  = date('m', $tsBulan);
    $labelsBulan[] = $namaBulan[$m] ?? $m;

    $stmtM = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE status = 'Disetujui' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
    $stmtM->execute([$ym]);
    $absenBulan = (int)$stmtM->fetchColumn();

    $persenHadirBulan = $totalSiswa > 0
        ? max(0, min(100, round((($totalSlotBulan - $absenBulan) / $totalSlotBulan) * 100, 1)))
        : 100;
    $dataHadir[] = $persenHadirBulan;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Absensia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (file_exists(__DIR__ . '/icons.php')) { include 'icons.php'; } ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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
            --crop-size: 220px;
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

        .avatar-hover-hint {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            background: rgba(34, 18, 9, 0.62);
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

        /* Bagian Log Out Sama Seperti Student Dashboard */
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

        /* Modal Konfirmasi Log Out Sama Seperti Student Dashboard */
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

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 18px 28px 28px 0;
            min-width: 0;
        }

        .top-bar-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1.5px solid var(--line-soft);
            margin-bottom: 18px;
        }

        .top-bar-left {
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

        .top-bar-admin h1 {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.2px;
            line-height: 1.25;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .notif-bell {
            position: relative;
            font-size: 1.45rem;
            color: var(--text-dark);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            flex-shrink: 0;
            transition: background-color 0.15s ease;
        }

        .notif-bell:hover {
            background-color: rgba(107, 68, 46, 0.08);
            color: var(--brown-btn);
        }

        .notif-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            background-color: var(--brown-btn);
            color: #FFFFFF;
            font-size: 0.65rem;
            font-weight: 700;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .toast-banner {
            padding: 11px 16px;
            border-radius: 11px;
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

        /* Banner Sambutan */
        .welcome-banner {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 14px rgba(107, 68, 46, 0.06);
            margin-bottom: 18px;
            min-width: 0;
        }

        .welcome-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            border: 2.5px solid var(--text-dark);
            background-color: #FFFFFF;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.15s ease;
        }

        .welcome-icon:hover {
            transform: scale(1.03);
        }

        .welcome-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .welcome-text {
            min-width: 0;
            flex: 1;
        }

        .welcome-text h2 {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.28;
            margin-bottom: 3px;
            overflow-wrap: anywhere;
        }

        .welcome-text p {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* 3 Kartu Statistik Utama */
        .dash-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            padding-bottom: 20px;
            border-bottom: 1.5px solid var(--line-soft);
            margin-bottom: 20px;
        }

        .dash-stat-card {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 16px 18px;
            box-shadow: 0 4px 14px rgba(107, 68, 46, 0.06);
            min-width: 0;
        }

        .dash-stat-title {
            font-size: 0.88rem;
            color: var(--text-dark);
            margin-bottom: 10px;
            text-align: center;
            font-weight: 700;
        }

        .dash-stat-body {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .dash-stat-body .bi {
            font-size: 2.15rem;
            color: #8C6750;
            line-height: 1;
        }

        .dash-stat-body span {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.1;
        }

        /* Grid Bawah: Grafik Kehadiran & Akses Cepat */
        .bottom-dash-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.42fr) minmax(0, 1fr);
            gap: 18px;
            align-items: stretch;
        }

        .dash-card-box {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 4px 14px rgba(107, 68, 46, 0.06);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .dash-card-heading {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.3;
            margin-bottom: 14px;
        }

        .chart-canvas-wrap {
            background-color: #FBF1E8;
            border-radius: 12px;
            padding: 12px 12px 8px;
            height: 230px;
            position: relative;
            width: 100%;
            flex: 1;
        }

        .quick-action-list {
            display: flex;
            flex-direction: column;
            gap: 11px;
            flex: 1;
            justify-content: center;
        }

        .quick-btn {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 16px;
            background-color: #FFFFFF;
            border: 1.5px solid var(--line-soft);
            border-radius: 12px;
            text-decoration: none;
            color: #6B442E;
            font-size: 0.9rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(107, 68, 46, 0.05);
            transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.14s ease;
        }

        .quick-btn .bi {
            color: #8C6750;
            font-size: 1.2rem;
            line-height: 1;
            flex-shrink: 0;
        }

        .quick-btn:hover {
            background-color: #FDE7D6;
            border-color: #D8B9A2;
            color: var(--text-dark);
            transform: translateX(2px);
        }

        /* Modal Crop & Kelola Avatar */
        .avatar-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(24, 14, 8, 0.58);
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
            max-width: 420px;
            background: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 18px 40px rgba(34, 18, 9, 0.24);
        }

        .avatar-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .avatar-modal-header h3 {
            font-size: 1.05rem;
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
            width: var(--crop-size);
            height: var(--crop-size);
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
            font-size: 5.5rem;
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
            padding: 10px 12px;
        }

        .zoom-control-row i {
            color: var(--brown-sidebar);
            font-size: 1rem;
        }

        .zoom-slider {
            flex: 1;
            accent-color: var(--brown-sidebar);
            cursor: pointer;
            min-width: 0;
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

        .btn-av-outline,
        .btn-av-danger {
            flex: 1 1 130px;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
        }

        .btn-av-outline {
            border: 1.5px solid var(--line-soft);
            background: var(--card-white);
            color: var(--text-dark);
        }

        .btn-av-outline:hover {
            background: var(--bg-cream);
        }

        .btn-av-danger {
            border: 1.5px solid #F5C2C0;
            background: #FDECEA;
            color: #C62828;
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

        /* Tablet & HP (<= 900px) */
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

            .top-bar-admin h1 {
                font-size: 1.2rem;
            }

            .dash-stats-grid,
            .bottom-dash-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }

        /* Layar HP Kecil (<= 560px) */
        @media (max-width: 560px) {
            :root {
                --crop-size: 180px;
            }

            .main-content {
                padding: 12px 12px 24px;
            }

            .top-bar-admin {
                margin-bottom: 14px;
                padding-bottom: 10px;
            }

            .top-bar-admin h1 {
                font-size: 1.05rem;
            }

            .welcome-banner {
                padding: 14px 16px;
                gap: 12px;
                border-radius: 14px;
                margin-bottom: 14px;
            }

            .welcome-icon {
                width: 48px;
                height: 48px;
                font-size: 1.7rem;
            }

            .welcome-text h2 {
                font-size: 1.05rem;
            }

            .welcome-text p {
                font-size: 0.82rem;
            }

            .dash-stat-card {
                padding: 14px 16px;
                border-radius: 14px;
            }

            .dash-stat-body .bi {
                font-size: 1.8rem;
            }

            .dash-stat-body span {
                font-size: 1.65rem;
            }

            .dash-card-box {
                padding: 14px 16px;
                border-radius: 14px;
            }

            .dash-card-heading {
                font-size: 1.02rem;
                margin-bottom: 10px;
            }

            .chart-canvas-wrap {
                height: 205px;
                padding: 10px 8px 6px;
            }

            .quick-btn {
                padding: 12px 14px;
                font-size: 0.85rem;
            }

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
                    <i class="bi bi-mortarboard-fill"></i>
                    <span><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>

            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item active"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                <a href="admin_data_siswa.php" class="menu-item"><i class="bi bi-clipboard"></i><span>Data Siswa</span></a>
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

    <!-- Modal Konfirmasi Log Out Sama Seperti Student Dashboard -->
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
                <input type="hidden" name="from" value="admin_dashboard.php">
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
        <div class="top-bar-admin">
            <div class="top-bar-left">
                <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <h1>DASHBOARD ADMIN</h1>
            </div>
            <a href="admin_konfirmasi.php" class="notif-bell" title="Konfirmasi Absen">
                <i class="bi bi-bell-fill"></i>
                <?php if ($jmlPending > 0): ?>
                    <span class="notif-badge"><?= $jmlPending ?></span>
                <?php endif; ?>
            </a>
        </div>

        <?php if ($avatarMsg !== ''): ?>
            <div class="toast-banner toast-ok"><i class="bi bi-check-circle-fill"></i> <span><?= htmlspecialchars($avatarMsg, ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endif; ?>
        <?php if ($avatarErr !== ''): ?>
            <div class="toast-banner toast-err"><i class="bi bi-exclamation-circle-fill"></i> <span><?= htmlspecialchars($avatarErr, ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endif; ?>

        <div class="welcome-banner">
            <div class="welcome-icon" id="bannerAvatarWrap" title="Klik untuk kelola foto profil">
                <?php if ($hasAvatar): ?>
                    <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar Admin" id="bannerAvatarImg">
                <?php else: ?>
                    <i class="bi bi-person-fill" id="bannerAvatarIcon"></i>
                <?php endif; ?>
            </div>
            <div class="welcome-text">
                <h2>Halo, <?= htmlspecialchars($admin['name'] ?? 'Salsabila Alkautsar', ENT_QUOTES, 'UTF-8') ?>!</h2>
                <p>Selamat datang di Absensia</p>
            </div>
        </div>

        <div class="dash-stats-grid">
            <div class="dash-stat-card">
                <div class="dash-stat-title">Total Siswa</div>
                <div class="dash-stat-body">
                    <i class="bi bi-people-fill"></i>
                    <span><?= $totalSiswa ?></span>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-title">Total Ketidakhadiran</div>
                <div class="dash-stat-body">
                    <i class="bi bi-calendar-x-fill"></i>
                    <span><?= $totalKetidakhadiran ?></span>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-title">Persentase Absen</div>
                <div class="dash-stat-body">
                    <i class="bi bi-pie-chart-fill"></i>
                    <span><?= $persenAbsen ?>%</span>
                </div>
            </div>
        </div>

        <div class="bottom-dash-grid">
            <div class="dash-card-box">
                <h3 class="dash-card-heading">Grafik Kehadiran</h3>
                <div class="chart-canvas-wrap">
                    <canvas id="grafikKehadiranChart"></canvas>
                </div>
            </div>

            <div class="dash-card-box">
                <h3 class="dash-card-heading">Akses Cepat</h3>
                <div class="quick-action-list">
                    <a href="admin_input_absen.php" class="quick-btn"><i class="bi bi-calendar-plus-fill"></i> <span>Input Ketidakhadiran</span></a>
                    <a href="admin_konfirmasi.php" class="quick-btn"><i class="bi bi-check2-circle"></i> <span>Konfirmasi Absen</span></a>
                    <a href="admin_laporan.php" class="quick-btn"><i class="bi bi-bar-chart-line-fill"></i> <span>Laporan Rekap</span></a>
                </div>
            </div>
        </div>
    </main>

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
                    <form method="POST" style="flex: 1 1 130px; margin: 0;" onsubmit="return confirm('Hapus foto profil dan kembalikan ke ikon avatar?');">
                        <button type="submit" name="hapus_avatar" class="btn-av-danger" style="width: 100%;">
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

        // Grafik Kehadiran 6 Bulan
        const ctxGrafik = document.getElementById('grafikKehadiranChart').getContext('2d');
        const labelsBulan = <?= json_encode($labelsBulan) ?>;
        const dataHadir = <?= json_encode($dataHadir) ?>;
        const isSmallScreen = window.innerWidth <= 560;

        const verticalDropLinePlugin = {
            id: 'verticalDropLine',
            beforeDatasetsDraw(chart) {
                const { ctx, chartArea } = chart;
                if (!chartArea) return;
                const meta = chart.getDatasetMeta(0);
                ctx.save();
                ctx.strokeStyle = '#7A5944';
                ctx.lineWidth = 1.2;
                meta.data.forEach((point) => {
                    ctx.beginPath();
                    ctx.moveTo(point.x, point.y);
                    ctx.lineTo(point.x, chartArea.bottom);
                    ctx.stroke();
                });
                ctx.restore();
            }
        };

        new Chart(ctxGrafik, {
            type: 'line',
            data: {
                labels: labelsBulan,
                datasets: [{
                    label: 'Persentase Kehadiran (%)',
                    data: dataHadir,
                    borderColor: '#5C3D2B',
                    backgroundColor: '#5C3D2B',
                    borderWidth: 2,
                    pointRadius: 3.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#5C3D2B',
                    pointBorderColor: '#5C3D2B',
                    tension: 0,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => `Kehadiran: ${context.parsed.y}%`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#6B4934', width: 1.5 },
                        ticks: {
                            color: '#1A110B',
                            font: { size: isSmallScreen ? 10 : 12, weight: '700' }
                        }
                    },
                    y: {
                        min: 0,
                        max: 100,
                        border: { display: false },
                        grid: { color: 'rgba(107, 73, 52, 0.12)', drawTicks: false },
                        ticks: {
                            stepSize: 25,
                            color: '#1A110B',
                            font: { size: isSmallScreen ? 10 : 12, weight: '700' },
                            callback: (value) => value + '%'
                        }
                    }
                }
            },
            plugins: [verticalDropLinePlugin]
        });

        // Fitur Crop & Kelola Avatar
        (function () {
            const modal = document.getElementById('avatarModal');
            const openBtn = document.getElementById('openAvatarModalBtn');
            const bannerAvatarWrap = document.getElementById('bannerAvatarWrap');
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

            let viewportSize = viewport.clientWidth || 220;
            let scale = 1;
            let offsetX = 0;
            let offsetY = 0;
            let baseWidth = viewportSize;
            let baseHeight = viewportSize;
            let isDragging = false;
            let startX = 0;
            let startY = 0;
            let hasNewImage = false;

            const existingAvatarUrl = <?= json_encode($hasAvatar ? $avatarUrl : '') ?>;

            function syncViewportSize() {
                const nextSize = viewport.clientWidth || 220;
                if (nextSize === viewportSize) return;
                const ratio = nextSize / viewportSize;
                viewportSize = nextSize;
                baseWidth *= ratio;
                baseHeight *= ratio;
                offsetX *= ratio;
                offsetY *= ratio;
                applyTransform();
            }

            function applyTransform() {
                const scaledW = baseWidth * scale;
                const scaledH = baseHeight * scale;
                const maxOffsetX = Math.max(0, (scaledW - viewportSize) / 2);
                const maxOffsetY = Math.max(0, (scaledH - viewportSize) / 2);

                offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, offsetX));
                offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, offsetY));

                previewImg.style.width = `${scaledW}px`;
                previewImg.style.height = `${scaledH}px`;
                previewImg.style.left = `${(viewportSize - scaledW) / 2 + offsetX}px`;
                previewImg.style.top = `${(viewportSize - scaledH) / 2 + offsetY}px`;
            }

            function loadImageToCropper(src, isUpload) {
                syncViewportSize();
                const img = new Image();
                img.onload = function () {
                    const ratio = img.naturalWidth / img.naturalHeight;
                    if (ratio >= 1) {
                        baseHeight = viewportSize;
                        baseWidth = viewportSize * ratio;
                    } else {
                        baseWidth = viewportSize;
                        baseHeight = viewportSize / ratio;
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
                syncViewportSize();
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

            openBtn.addEventListener('click', openModal);
            bannerAvatarWrap.addEventListener('click', openModal);
            closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });

            window.addEventListener('resize', () => {
                if (modal.classList.contains('show')) {
                    syncViewportSize();
                }
            });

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

            zoomSlider.addEventListener('input', function () {
                scale = parseFloat(this.value);
                zoomValueText.textContent = `${Math.round(scale * 100)}%`;
                applyTransform();
            });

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

            saveCropForm.addEventListener('submit', function (e) {
                if (!hasNewImage || !previewImg.src) {
                    e.preventDefault();
                    return;
                }

                const outputSize = 360;
                const ratioOut = outputSize / viewportSize;
                const canvas = document.createElement('canvas');
                canvas.width = outputSize;
                canvas.height = outputSize;
                const ctx = canvas.getContext('2d');

                const scaledW = baseWidth * scale;
                const scaledH = baseHeight * scale;
                const drawX = ((viewportSize - scaledW) / 2 + offsetX) * ratioOut;
                const drawY = ((viewportSize - scaledH) / 2 + offsetY) * ratioOut;
                const drawW = scaledW * ratioOut;
                const drawH = scaledH * ratioOut;

                ctx.clearRect(0, 0, outputSize, outputSize);
                ctx.drawImage(previewImg, drawX, drawY, drawW, drawH);

                croppedImageInput.value = canvas.toDataURL('image/png');
            });
        })();
    </script>

</body>
</html>