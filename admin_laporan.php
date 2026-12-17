<?php
require_once 'config.php';
requireLogin('admin');

// Ambil data profil admin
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

$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
    '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

function formatTanggalIndo($tanggal, $bulanIndo) {
    if (empty($tanggal)) return '-';
    $ts = strtotime($tanggal);
    if ($ts === false) return htmlspecialchars((string)$tanggal, ENT_QUOTES, 'UTF-8');
    [$thn, $bln, $tgl] = explode('-', date('Y-m-d', $ts));
    return (int)$tgl . ' ' . ($bulanIndo[$bln] ?? $bln) . ' ' . $thn;
}

function formatLabelBulanTahun($ym, $bulanIndo) {
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) {
        return $ym;
    }
    [$thn, $bln] = explode('-', $ym);
    return ($bulanIndo[$bln] ?? $bln) . ' ' . $thn;
}

// Ambil semua bulan & tahun unik dari data absensi yang disetujui (Sakit, Izin, Alpa)
$sqlBulan = "SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS ym
             FROM absensi
             WHERE status = 'Disetujui'
               AND LOWER(TRIM(jenis)) IN ('sakit', 'izin', 'alpa')
               AND tanggal IS NOT NULL
             ORDER BY ym DESC";
$daftarBulan = $pdo->query($sqlBulan)->fetchAll(PDO::FETCH_COLUMN);

if (empty($daftarBulan)) {
    $daftarBulan = [date('Y-m')];
}

// Parameter filter periode, bulan, dan halaman
$periode = $_GET['periode'] ?? 'Bulanan';
if (!in_array($periode, ['Mingguan', 'Bulanan', 'Semester'], true)) {
    $periode = 'Bulanan';
}

$bulanInput = $_GET['bulan'] ?? $daftarBulan[0];
$bulan = in_array($bulanInput, $daftarBulan, true) ? $bulanInput : $daftarBulan[0];
$halaman = max(1, (int)($_GET['hal'] ?? 1));

// Kondisi filter tanggal sesuai tab periode
$dateCondition = "DATE_FORMAT(a.tanggal, '%Y-%m') = ?";
$paramDate = [$bulan];

if ($periode === 'Mingguan') {
    $dateCondition = "a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $paramDate = [];
} elseif ($periode === 'Semester') {
    $dateCondition = "a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
    $paramDate = [];
}

// Ambil seluruh data siswa yang disetujui (Sakit, Izin, Alpa)
$sqlDaftar = "SELECT a.id, u.name AS nama_siswa, a.jenis, a.tanggal
                FROM absensi a
                JOIN users u ON a.user_id = u.id
                WHERE a.status = 'Disetujui'
                AND LOWER(TRIM(a.jenis)) IN ('sakit', 'izin', 'alpa')
                AND $dateCondition
                ORDER BY a.tanggal ASC, a.id ASC";
$stmtDaftar = $pdo->prepare($sqlDaftar);
$stmtDaftar->execute($paramDate);
$rowsAbsen = $stmtDaftar->fetchAll(PDO::FETCH_ASSOC);

$daftarSiswa = [];
foreach ($rowsAbsen as $r) {
    $jenisClean = ucfirst(strtolower(trim($r['jenis'] ?? '-')));
    $daftarSiswa[] = [
        'nama_siswa'   => trim((string)($r['nama_siswa'] ?? '-')),
        'status'       => $jenisClean,
        'tanggal_indo' => formatTanggalIndo($r['tanggal'] ?? '', $bulanIndo)
    ];
}

$labelPeriodeTampil = ($periode === 'Bulanan')
    ? formatLabelBulanTahun($bulan, $bulanIndo)
    : $periode;

$urlUnduhExcel = "admin_laporan.php?periode=" . urlencode($periode) . "&bulan=" . urlencode($bulan) . "&export=excel";

// Fitur Ekspor Excel (.xls) -> Seluruh data siswa disetujui (Sakit, Izin, Alpa), status solid
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $safeFile = preg_replace('/[^A-Za-z0-9_-]/', '_', $labelPeriodeTampil);
    $filename = "Laporan_Rekap_Absensi_{$safeFile}.xls";

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"{$filename}\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "\xEF\xBB\xBF";
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'></head><body>";
    echo "<h3 style='font-family: Poppins, Arial, sans-serif; color: #2B180C;'>Daftar Siswa Tidak Hadir (Disetujui) - " . htmlspecialchars($labelPeriodeTampil, ENT_QUOTES, 'UTF-8') . "</h3>";
    echo "<table border='1' cellspacing='0' cellpadding='8' style='border-collapse: collapse; font-family: Poppins, Arial, sans-serif; font-size: 13px;'>";
    echo "<thead><tr style='background-color: #6B442E; color: #FFFFFF; font-weight: bold;'>";
    echo "<th style='text-align:center; width:60px;'>No</th>";
    echo "<th style='text-align:left; width:260px;'>Nama Siswa</th>";
    echo "<th style='text-align:center; width:130px;'>Status</th>";
    echo "<th style='text-align:center; width:190px;'>Tanggal</th>";
    echo "</tr></thead><tbody>";

    if (!empty($daftarSiswa)) {
        foreach ($daftarSiswa as $idx => $s) {
            $bgBadge = '#6B442E';
            $stLower = strtolower($s['status']);
            if ($stLower === 'izin') $bgBadge = '#543522';
            elseif ($stLower === 'alpa') $bgBadge = '#7E2D1C';

            echo "<tr>";
            echo "<td style='text-align:center; font-weight:bold; color:#2B180C;'>" . ($idx + 1) . "</td>";
            echo "<td style='text-align:left; font-weight:bold; color:#2B180C;'>" . htmlspecialchars($s['nama_siswa'], ENT_QUOTES, 'UTF-8') . "</td>";
            echo "<td style='text-align:center; background-color:{$bgBadge}; color:#FFFFFF; font-weight:bold;'>" . htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8') . "</td>";
            echo "<td style='text-align:center; font-weight:bold; color:#2B180C;'>" . htmlspecialchars($s['tanggal_indo'], ENT_QUOTES, 'UTF-8') . "</td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='4' style='text-align:center; font-weight:bold; color:#2B180C;'>Tidak ada data ketidakhadiran yang disetujui</td></tr>";
    }

    echo "</tbody></table></body></html>";
    exit;
}

// Maksimal 6 data siswa per tabel (tanpa batas jumlah tabel)
$perTabel = 6;
$totalData = count($daftarSiswa);
$totalTabel = max(1, (int)ceil($totalData / $perTabel));
if ($halaman > $totalTabel) {
    $halaman = $totalTabel;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekap - Absensia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        :root {
            --brown-sidebar: #6B442E;
            --brown-btn: #6B442E;
            --brown-btn-hover: #533320;
            --brown-menu-active: #8C6750;
            --bg-cream: #F9ECE2;
            --tab-active-bg: #FDE7D6;
            --card-white: #FFFDFB;
            --line-soft: #E8D5C6;
            --text-dark: #2B180C;
            --text-muted: #7C5C49;
        }

        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        /* Sidebar Sama Seperti Dashboard */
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

        /* Bagian Log Out Sama Seperti Dashboard */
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

        /* Modal Konfirmasi Log Out Sama Seperti Dashboard */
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

        /* Konten Utama Laporan Rekap */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 18px 24px 24px 0;
            min-width: 0;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 10px;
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
            background-color: var(--tab-active-bg);
        }

        .page-header h1 {
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.2px;
            line-height: 1.25;
            margin: 0;
        }

        .header-line {
            height: 1.5px;
            background-color: var(--line-soft);
            margin-bottom: 12px;
        }

        .page-subtitle {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--text-dark);
            line-height: 1.5;
            margin-bottom: 18px;
        }

        .filter-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(110px, 215px));
            gap: 14px;
            margin-bottom: 18px;
        }

        .tab-pill {
            text-align: center;
            padding: 10px 14px;
            background-color: #FFFFFF;
            color: var(--text-dark);
            text-decoration: none;
            border: 1.5px solid var(--line-soft);
            border-radius: 10px;
            font-size: 0.92rem;
            font-weight: 700;
            line-height: 1.3;
            transition: all 0.18s ease;
        }

        .tab-pill:hover {
            border-color: #D5BEA9;
        }

        .tab-pill.active {
            background-color: var(--tab-active-bg);
            border-color: #D8B9A2;
            border-bottom: 3.5px solid var(--brown-btn);
        }

        /* Baris Bulan, Tombol Ekspor & Nomor Tabel */
        .rekap-action-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            margin-bottom: 16px;
            border-bottom: 1.5px solid var(--line-soft);
        }

        .select-bulan {
            padding: 9px 14px;
            border-radius: 10px;
            border: 1.5px solid var(--line-soft);
            background-color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.35;
            min-width: 195px;
            cursor: pointer;
            outline: none;
        }

        .btn-brown-action {
            padding: 9px 16px;
            background-color: var(--brown-btn);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            line-height: 1.35;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background-color 0.18s ease, transform 0.1s ease;
        }

        .btn-brown-action:hover {
            background-color: var(--brown-btn-hover);
        }

        .btn-brown-action:active {
            transform: scale(0.98);
        }

        .btn-outline-soft {
            padding: 9px 16px;
            background-color: #FFFFFF;
            color: var(--text-dark);
            border: 1.5px solid var(--line-soft);
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            line-height: 1.35;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease;
        }

        .btn-outline-soft:hover {
            background-color: var(--tab-active-bg);
            border-color: #D8B9A2;
        }

        .pagination-bar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background-color: #FFFFFF;
            padding: 5px 10px;
            border-radius: 10px;
            border: 1.5px solid var(--line-soft);
            margin-left: auto;
            flex-wrap: wrap;
        }

        .page-meta {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-right: 4px;
        }

        .page-btn {
            background-color: var(--bg-cream);
            color: var(--brown-btn);
            border: 1px solid var(--line-soft);
            border-radius: 7px;
            padding: 3px 10px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .page-btn.active, .page-btn:hover:not(:disabled) {
            background-color: var(--brown-btn);
            color: #FFFFFF;
            border-color: var(--brown-btn);
        }

        .page-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        /* Judul Tengah Atas Rapi + Tabel Maksimal 6 Siswa */
        .table-section-wrapper {
            width: 100%;
            max-width: 820px;
            margin: 0 auto;
        }

        .table-top-center {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }

        .table-title-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            text-align: center;
        }

        .table-title-row i {
            font-size: 1.7rem;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        .table-title-row h2 {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.2px;
            line-height: 1.3;
            text-align: center;
        }

        /* Kartu Tabel (Max 6 Siswa per Tabel) */
        .rekap-table-card {
            background-color: var(--card-white);
            border-radius: 16px;
            border: 1.5px solid var(--line-soft);
            box-shadow: 0 5px 15px rgba(107, 68, 46, 0.08);
            overflow-x: auto;
        }

        table.rekap-table {
            width: 100%;
            min-width: 560px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.rekap-table th {
            padding: 12px 14px;
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.35;
            border-bottom: 1.5px solid var(--line-soft);
            background-color: #FFFDFB;
            text-align: center;
        }

        table.rekap-table td {
            padding: 10px 14px;
            height: 46px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--text-dark);
            line-height: 1.4;
            border-bottom: 1px solid #F1E3D8;
        }

        table.rekap-table td.col-nama,
        table.rekap-table td.col-tanggal {
            font-weight: 700;
        }

        table.rekap-table tr:last-child td {
            border-bottom: none;
        }

        table.rekap-table tbody tr:hover {
            background-color: #FCF5EF;
        }

        table.rekap-table th:not(:last-child),
        table.rekap-table td:not(:last-child) {
            border-right: 1.5px solid #EFE0D5;
        }

        .col-no { width: 68px; text-align: center; }
        .col-nama { width: 42%; text-align: left; padding-left: 18px !important; }
        .col-status { width: 22%; text-align: center; }
        .col-tanggal { width: 26%; text-align: center; }

        /* Badge Status Solid */
        .status-badge {
            display: inline-block;
            background-color: #6B442E !important;
            color: #FFFFFF !important;
            opacity: 1 !important;
            padding: 4px 18px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            line-height: 1.3;
            min-width: 78px;
            text-align: center;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .status-badge.jenis-alpa {
            background-color: #7E2D1C !important;
            color: #FFFFFF !important;
        }

        /* Modal Tinjau Laporan Sebelum Cetak / Unduh */
        .preview-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(43, 24, 12, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 4500;
        }

        .preview-modal-backdrop.show {
            display: flex;
        }

        .preview-modal-box {
            width: 100%;
            max-width: 820px;
            max-height: 88vh;
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 18px;
            box-shadow: 0 14px 36px rgba(43, 24, 12, 0.25);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .preview-modal-header {
            padding: 16px 22px;
            background-color: var(--bg-cream);
            border-bottom: 1.5px solid var(--line-soft);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .preview-modal-header h3 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.3;
        }

        .preview-modal-header p {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .preview-modal-close {
            background: #FFFFFF;
            border: 1.5px solid var(--line-soft);
            color: var(--text-dark);
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .preview-modal-close:hover {
            background-color: var(--tab-active-bg);
        }

        .preview-modal-body {
            padding: 18px 22px;
            overflow-y: auto;
            flex: 1;
        }

        .preview-summary-strip {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background-color: #FCF5EF;
            border: 1px solid var(--line-soft);
            border-radius: 10px;
            margin-bottom: 14px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        table.preview-tbl {
            width: 100%;
            min-width: 500px;
            border-collapse: collapse;
            background-color: #FFFFFF;
            border: 1.5px solid var(--line-soft);
        }

        table.preview-tbl th {
            background-color: #6B442E !important;
            color: #FFFFFF !important;
            padding: 9px 12px;
            font-size: 0.84rem;
            font-weight: 700;
            border: 1px solid #533320;
        }

        table.preview-tbl td {
            padding: 8px 12px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-dark);
            border: 1px solid #E8D5C6;
        }

        .preview-modal-footer {
            padding: 14px 22px;
            background-color: var(--bg-cream);
            border-top: 1.5px solid var(--line-soft);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Area Render Ekspor PDF */
        #pdfExportContainer {
            position: fixed;
            left: -9999px;
            top: 0;
            width: 760px;
            background-color: #FFFFFF;
            color: #2B180C;
            padding: 24px;
        }

        .pdf-doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #6B442E;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .pdf-doc-header h2 {
            font-size: 18px;
            font-weight: 800;
            color: #6B442E;
            line-height: 1.3;
        }

        .pdf-doc-header p {
            font-size: 12px;
            font-weight: 600;
            color: #4A3224;
            line-height: 1.45;
        }

        .pdf-full-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #D9C3B4;
        }

        .pdf-full-table th {
            background-color: #6B442E !important;
            color: #FFFFFF !important;
            opacity: 1 !important;
            padding: 9px 12px;
            font-size: 12.5px;
            font-weight: 700;
            border: 1px solid #533320;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .pdf-full-table td {
            padding: 8px 12px;
            font-size: 12.5px;
            font-weight: 600;
            color: #2B180C !important;
            opacity: 1 !important;
            background-color: #FFFFFF !important;
            border: 1px solid #E2CFC3;
        }

        @media (max-width: 1180px) {
            .pagination-bar {
                margin-left: 0;
            }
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

            .page-header h1 {
                font-size: 1.35rem;
            }

            .filter-tabs {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 10px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 12px 12px 24px;
            }

            .page-header h1 {
                font-size: 1.2rem;
            }

            .select-bulan {
                width: 100%;
                min-width: 0;
            }

            .table-title-row h2 {
                font-size: 1.15rem;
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
                <a href="admin_input_absen.php" class="menu-item"><i class="bi bi-calendar2-check"></i><span>Input Ketidakhadiran</span></a>
                <a href="admin_konfirmasi.php" class="menu-item"><i class="bi bi-check2-square"></i><span>Konfirmasi Absen</span></a>
                <a href="admin_laporan.php" class="menu-item active"><i class="bi bi-clipboard-data"></i><span>Laporan Rekap</span></a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <button type="button" id="openLogoutModalBtn" class="logout-link">
                <i class="bi bi-door-open-fill"></i><span>Log Out</span>
            </button>
        </div>
    </aside>

    <!-- Modal Konfirmasi Log Out Sama Seperti Dashboard -->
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
                <input type="hidden" name="from" value="admin_laporan.php">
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
        <div class="page-header">
            <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i>
            </button>
            <h1>Laporan Rekap</h1>
        </div>
        <div class="header-line"></div>
        <p class="page-subtitle">Lihat laporan rekap ketidakhadiran siswa.</p>

        <div class="filter-tabs">
            <a href="admin_laporan.php?periode=Mingguan&bulan=<?= urlencode($bulan) ?>" class="tab-pill <?= $periode === 'Mingguan' ? 'active' : '' ?>">Mingguan</a>
            <a href="admin_laporan.php?periode=Bulanan&bulan=<?= urlencode($bulan) ?>" class="tab-pill <?= $periode === 'Bulanan' ? 'active' : '' ?>">Bulanan</a>
            <a href="admin_laporan.php?periode=Semester&bulan=<?= urlencode($bulan) ?>" class="tab-pill <?= $periode === 'Semester' ? 'active' : '' ?>">Semester</a>
        </div>

        <div class="rekap-action-bar">
            <form method="GET" action="admin_laporan.php" style="display: inline-flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <input type="hidden" name="periode" value="<?= htmlspecialchars($periode, ENT_QUOTES, 'UTF-8') ?>">

                <select name="bulan" id="selectBulan" class="select-bulan">
                    <?php foreach ($daftarBulan as $ym): ?>
                        <option value="<?= htmlspecialchars($ym, ENT_QUOTES, 'UTF-8') ?>" <?= $ym === $bulan ? 'selected' : '' ?>>
                            <?= htmlspecialchars(formatLabelBulanTahun($ym, $bulanIndo), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn-brown-action">Tampilkan Rekap</button>
            </form>

            <button type="button" onclick="bukaTinjauanEkspor('excel')" class="btn-brown-action">
                <i class="bi bi-download"></i> Ekspor Excel
            </button>

            <button type="button" onclick="bukaTinjauanEkspor('pdf')" class="btn-brown-action">
                <i class="bi bi-download"></i> Ekspor PDF
            </button>

            <div class="pagination-bar" id="paginationNav"></div>
        </div>

        <div class="table-section-wrapper">
            <div class="table-top-center">
                <div class="table-title-row">
                    <i class="bi bi-people-fill"></i>
                    <h2>Daftar Siswa Tidak Hadir</h2>
                </div>
            </div>

            <div class="rekap-table-card">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th class="col-nama">Nama Siswa</th>
                            <th class="col-status">Status</th>
                            <th class="col-tanggal">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody id="rekapTableBody"></tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Tinjau Laporan Sebelum Diunduh -->
    <div class="preview-modal-backdrop" id="previewModal" onclick="tutupTinjauanJikaBackdrop(event)">
        <div class="preview-modal-box">
            <div class="preview-modal-header">
                <div>
                    <h3 id="previewModalTitle">Tinjauan Laporan Rekap</h3>
                    <p id="previewModalDesc">Periksa kembali seluruh data siswa yang disetujui sebelum mengunduh laporan.</p>
                </div>
                <button type="button" class="preview-modal-close" onclick="tutupTinjauanEkspor()" aria-label="Tutup">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="preview-modal-body">
                <div class="preview-summary-strip">
                    <span>Periode: <strong><?= htmlspecialchars($labelPeriodeTampil, ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <span>Status: <strong>Disetujui (Sakit, Izin, Alpa)</strong></span>
                    <span>Total Data: <strong><?= $totalData ?></strong> Siswa</span>
                </div>

                <div style="overflow-x: auto;">
                    <table class="preview-tbl">
                        <thead>
                            <tr>
                                <th style="width: 56px; text-align: center;">No</th>
                                <th style="text-align: left;">Nama Siswa</th>
                                <th style="width: 130px; text-align: center;">Status</th>
                                <th style="width: 185px; text-align: center;">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody id="previewTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="preview-modal-footer">
                <button type="button" class="btn-outline-soft" onclick="tutupTinjauanEkspor()">Tutup</button>
                <a href="<?= htmlspecialchars($urlUnduhExcel, ENT_QUOTES, 'UTF-8') ?>" id="btnKonfirmasiExcel" class="btn-brown-action" style="display: none;">
                    <i class="bi bi-download"></i> Unduh Excel
                </a>
                <button type="button" id="btnKonfirmasiPdf" onclick="prosesUnduhPdf()" class="btn-brown-action" style="display: none;">
                    <i class="bi bi-download"></i> Unduh PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Kontainer Tersembunyi untuk Ekspor PDF Seluruh Siswa Disetujui -->
    <div id="pdfExportContainer">
        <div class="pdf-doc-header">
            <div>
                <h2>LAPORAN REKAP KETIDAKHADIRAN SISWA</h2>
                <p><?= htmlspecialchars($kelasTerdaftar, ENT_QUOTES, 'UTF-8') ?> &bull; Periode: <span id="pdfPeriodeText"><?= htmlspecialchars($labelPeriodeTampil, ENT_QUOTES, 'UTF-8') ?></span></p>
            </div>
            <div style="text-align: right;">
                <p>Status: <strong>Disetujui (Sakit, Izin, Alpa)</strong></p>
                <p>Total Data: <strong id="pdfTotalText"><?= $totalData ?></strong> Siswa</p>
            </div>
        </div>

        <table class="pdf-full-table">
            <thead>
                <tr>
                    <th style="width: 55px; text-align: center;">No</th>
                    <th style="text-align: left;">Nama Siswa</th>
                    <th style="width: 125px; text-align: center;">Status</th>
                    <th style="width: 180px; text-align: center;">Tanggal</th>
                </tr>
            </thead>
            <tbody id="pdfFullTableBody"></tbody>
        </table>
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

        const seluruhSiswaDisetujui = <?= json_encode($daftarSiswa, JSON_UNESCAPED_UNICODE) ?>;
        const maksimalBarisPerTabel = 6;
        let tabelAktif = <?= (int)$halaman ?>;

        function escapeHtml(teks) {
            const div = document.createElement('div');
            div.textContent = teks ?? '';
            return div.innerHTML;
        }

        function buatBadgeSolid(status) {
            const bersih = String(status || '-').trim();
            const kelasAlpa = bersih.toLowerCase() === 'alpa' ? 'jenis-alpa' : '';
            return `<span class="status-badge ${kelasAlpa}">${escapeHtml(bersih)}</span>`;
        }

        function renderTabel(halamanTujuan) {
            const totalData = seluruhSiswaDisetujui.length;
            const totalTabel = Math.max(1, Math.ceil(totalData / maksimalBarisPerTabel));
            tabelAktif = Math.min(Math.max(1, halamanTujuan), totalTabel);

            const mulai = (tabelAktif - 1) * maksimalBarisPerTabel;
            const potongan = seluruhSiswaDisetujui.slice(mulai, mulai + maksimalBarisPerTabel);
            const tbody = document.getElementById('rekapTableBody');

            let htmlRows = '';
            for (let i = 0; i < maksimalBarisPerTabel; i++) {
                const noUrut = i + 1;
                const item = potongan[i];
                if (item) {
                    htmlRows += `
                        <tr>
                            <td class="col-no">${noUrut}</td>
                            <td class="col-nama">${escapeHtml(item.nama_siswa)}</td>
                            <td class="col-status">${buatBadgeSolid(item.status)}</td>
                            <td class="col-tanggal">${escapeHtml(item.tanggal_indo)}</td>
                        </tr>
                    `;
                } else {
                    htmlRows += `
                        <tr>
                            <td class="col-no">${noUrut}</td>
                            <td class="col-nama"></td>
                            <td class="col-status"></td>
                            <td class="col-tanggal"></td>
                        </tr>
                    `;
                }
            }
            tbody.innerHTML = htmlRows;

            const navEl = document.getElementById('paginationNav');
            let navHtml = `<span class="page-meta">Tabel ${tabelAktif} / ${totalTabel}</span>`;
            navHtml += `<button type="button" class="page-btn" onclick="renderTabel(${tabelAktif - 1})" ${tabelAktif <= 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>`;

            for (let t = 1; t <= totalTabel; t++) {
                navHtml += `<button type="button" class="page-btn ${t === tabelAktif ? 'active' : ''}" onclick="renderTabel(${t})">${t}</button>`;
            }

            navHtml += `<button type="button" class="page-btn" onclick="renderTabel(${tabelAktif + 1})" ${tabelAktif >= totalTabel ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
            navEl.innerHTML = navHtml;
        }

        function isiBarisSeluruhSiswa(targetTbody) {
            if (seluruhSiswaDisetujui.length === 0) {
                targetTbody.innerHTML = `
                    <tr>
                        <td colspan="4" style="text-align:center; font-weight:700;">Tidak ada data ketidakhadiran yang disetujui</td>
                    </tr>
                `;
                return;
            }

            targetTbody.innerHTML = seluruhSiswaDisetujui.map((item, idx) => `
                <tr>
                    <td style="text-align:center;">${idx + 1}</td>
                    <td style="text-align:left; font-weight:700;">${escapeHtml(item.nama_siswa)}</td>
                    <td style="text-align:center;">${buatBadgeSolid(item.status)}</td>
                    <td style="text-align:center; font-weight:700;">${escapeHtml(item.tanggal_indo)}</td>
                </tr>
            `).join('');
        }

        function bukaTinjauanEkspor(tipe) {
            const modal = document.getElementById('previewModal');
            const titleEl = document.getElementById('previewModalTitle');
            const descEl = document.getElementById('previewModalDesc');
            const btnExcel = document.getElementById('btnKonfirmasiExcel');
            const btnPdf = document.getElementById('btnKonfirmasiPdf');
            const previewTbody = document.getElementById('previewTableBody');

            isiBarisSeluruhSiswa(previewTbody);

            if (tipe === 'excel') {
                titleEl.textContent = 'Tinjauan Laporan Rekap (Ekspor Excel)';
                descEl.textContent = 'Pastikan seluruh data siswa yang disetujui sudah sesuai sebelum mengunduh file Excel.';
                btnExcel.style.display = 'inline-flex';
                btnPdf.style.display = 'none';
            } else {
                titleEl.textContent = 'Tinjauan Laporan Rekap (Ekspor PDF)';
                descEl.textContent = 'Pastikan seluruh data siswa yang disetujui sudah sesuai sebelum mengunduh file PDF.';
                btnExcel.style.display = 'none';
                btnPdf.style.display = 'inline-flex';
            }

            modal.classList.add('show');
        }

        function tutupTinjauanEkspor() {
            document.getElementById('previewModal').classList.remove('show');
        }

        function tutupTinjauanJikaBackdrop(event) {
            if (event.target.id === 'previewModal') {
                tutupTinjauanEkspor();
            }
        }

        function prosesUnduhPdf() {
            const pdfTbody = document.getElementById('pdfFullTableBody');
            const container = document.getElementById('pdfExportContainer');

            isiBarisSeluruhSiswa(pdfTbody);

            container.style.position = 'static';
            container.style.left = '0';

            const labelPeriode = <?= json_encode(preg_replace('/[^A-Za-z0-9_-]+/', '_', $labelPeriodeTampil)) ?>;
            const opt = {
                margin:      [10, 10, 10, 10],
                filename:    `Laporan_Rekap_Absensi_${labelPeriode}.pdf`,
                image:       { type: 'jpeg', quality: 1 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#FFFFFF' },
                jsPDF:       { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak:   { mode: ['css', 'legacy'] }
            };

            html2pdf().set(opt).from(container).save().then(() => {
                container.style.position = 'fixed';
                container.style.left = '-9999px';
                tutupTinjauanEkspor();
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderTabel(tabelAktif);
        });
    </script>
</body>
</html>