<?php
require_once 'config.php';
requireLogin('student');

$userId = (int)$_SESSION['user_id'];
$error = '';
$pengajuanBerhasil = false;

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

$jenisInput = '';
$tanggalInput = '';
$keteranganInput = '';

// Handler pengajuan ketidakhadiran (wajib menyertakan foto bukti agar sukses)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_ketidakhadiran'])) {
    $jenisInput      = trim($_POST['jenis'] ?? '');
    $tanggalInput    = trim($_POST['tanggal'] ?? '');
    $keteranganInput = trim($_POST['keterangan'] ?? '');
    $buktiName       = null;

    if (empty($jenisInput) || empty($tanggalInput)) {
        $error = "Jenis absen dan tanggal ketidakhadiran wajib diisi!";
    } elseif (!in_array($jenisInput, ['Sakit', 'Izin'], true)) {
        $error = "Pilihan jenis absen tidak valid!";
    } elseif (empty($_FILES['bukti']['name']) || ($_FILES['bukti']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = "Foto bukti wajib diunggah! Pengajuan hanya berhasil jika menambahkan foto.";
    } else {
        $fileErr = $_FILES['bukti']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($fileErr !== UPLOAD_ERR_OK) {
            $error = "Terjadi kesalahan saat mengunggah foto bukti.";
        } else {
            $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png'];
            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
            $mime = $finfo ? finfo_file($finfo, $_FILES['bukti']['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            $allowedMime = ['image/jpeg', 'image/jpg', 'image/png'];

            if (!in_array($ext, $allowed, true) || ($mime !== false && $mime !== '' && !in_array($mime, $allowedMime, true))) {
                $error = "Format file harus JPG, PNG, atau JPEG!";
            } elseif (($_FILES['bukti']['size'] ?? 0) > 5 * 1024 * 1024) {
                $error = "Ukuran foto bukti maksimal 5 MB!";
            } else {
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $buktiName = 'bukti_' . $userId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['bukti']['tmp_name'], $uploadDir . $buktiName)) {
                    $stmt = $pdo->prepare(
                        "INSERT INTO absensi (user_id, tanggal, jenis, keterangan, bukti, status)
                         VALUES (?, ?, ?, ?, ?, 'Menunggu')"
                    );
                    if ($stmt->execute([$userId, $tanggalInput, $jenisInput, $keteranganInput, $buktiName])) {
                        $pengajuanBerhasil = true;
                        $jenisInput = '';
                        $tanggalInput = '';
                        $keteranganInput = '';
                    } else {
                        if (file_exists($uploadDir . $buktiName)) {
                            @unlink($uploadDir . $buktiName);
                        }
                        $error = "Gagal mengirim pengajuan absen.";
                    }
                } else {
                    $error = "Gagal menyimpan file foto bukti ke folder uploads.";
                }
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
    <title>Ajukan Ketidakhadiran - Absensia</title>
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
            .logout-modal-actions {
                flex-direction: column;
                gap: 12px;
            }
            .btn-logout-cancel,
            .btn-logout-confirm {
                width: 100%;
            }
        }

        /* Modal Pengajuan Absen Berhasil Sesuai Desain */
        .success-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(249, 236, 226, 0.72);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            z-index: 6500;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-modal-backdrop.show {
            display: flex;
        }

        .success-modal-card {
            position: relative;
            width: 100%;
            max-width: 640px;
            background-color: #FAF6F3;
            border: 1.5px solid #ECE2DA;
            border-radius: 26px;
            padding: 40px 36px 36px;
            box-shadow: 0 20px 50px rgba(43, 24, 12, 0.18);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .success-modal-close {
            position: absolute;
            top: 20px;
            right: 22px;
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

        .success-modal-close:hover {
            background-color: rgba(92, 58, 38, 0.08);
            transform: scale(1.06);
        }

        .success-check-ring {
            width: 108px;
            height: 108px;
            border-radius: 50%;
            border: 4.5px solid #59B373;
            color: #59B373;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.6rem;
            line-height: 1;
            margin-bottom: 18px;
            background-color: rgba(89, 179, 115, 0.05);
        }

        .success-modal-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: #1A110B;
            line-height: 1.25;
            margin-bottom: 10px;
        }

        .success-modal-desc {
            font-size: 1.05rem;
            font-weight: 500;
            color: #2B180C;
            line-height: 1.5;
            max-width: 460px;
            margin-bottom: 26px;
        }

        .btn-kembali-beranda {
            width: 100%;
            max-width: 430px;
            height: 50px;
            border-radius: 12px;
            border: none;
            background-color: #5C3A26;
            color: #FFFFFF;
            font-size: 1.05rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 6px 14px rgba(92, 58, 38, 0.18);
            transition: background-color 0.15s ease, transform 0.12s ease;
        }

        .btn-kembali-beranda:hover {
            background-color: #462A1A;
            transform: translateY(-1px);
        }

        @media (max-width: 600px) {
            .success-modal-card {
                padding: 34px 20px 28px;
                border-radius: 20px;
            }
            .success-modal-title {
                font-size: 1.45rem;
            }
            .success-modal-desc {
                font-size: 0.95rem;
            }
        }

        /* Main Content Sesuai Desain */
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

        .alert-banner {
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .alert-error {
            background-color: #FDECEA;
            color: #C62828;
            border: 1.5px solid #F5C2C0;
        }

        .ajukan-form-card {
            background-color: var(--card-white);
            border: 1.5px solid var(--line-soft);
            border-radius: 16px;
            padding: 20px 24px 24px;
            box-shadow: 0 4px 16px rgba(107, 68, 46, 0.06);
        }

        .form-block {
            margin-bottom: 14px;
        }

        .form-section-title {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
            padding-left: 9px;
            border-left: 3px solid var(--brown-sidebar);
            line-height: 1.3;
        }

        .radio-inline-group {
            display: flex;
            gap: 28px;
            align-items: center;
            padding-left: 4px;
        }

        .radio-inline-group label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--text-dark);
            cursor: pointer;
        }

        .radio-inline-group input[type="radio"] {
            accent-color: var(--brown-sidebar);
            width: 17px;
            height: 17px;
            cursor: pointer;
        }

        .date-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .date-leading-icon {
            position: absolute;
            left: 14px;
            color: var(--text-dark);
            font-size: 1rem;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
        }

        .input-white-box {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            background-color: #FFFFFF;
            border: 1.5px solid #E5D4C6;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-dark);
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .input-white-box.with-leading-icon {
            padding-left: 40px;
        }

        .input-white-box::placeholder {
            color: var(--text-muted);
            font-weight: 400;
        }

        .input-white-box:focus {
            border-color: var(--brown-sidebar);
            box-shadow: 0 0 0 3px rgba(107, 68, 46, 0.12);
        }

        /* Kolom Upload Bukti Foto Sesuai Desain */
        .upload-card-box {
            background-color: #FCF7F2;
            border: 1.5px dashed #DFCBB9;
            border-radius: 14px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            flex-wrap: wrap;
        }

        .upload-preview-frame {
            width: 112px;
            height: 84px;
            border-radius: 12px;
            background-color: #FFFFFF;
            border: 1.5px solid #E5D4C6;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: var(--text-dark);
            font-size: 2.3rem;
        }

        .upload-preview-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .upload-info-area {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .upload-info-area h4 {
            font-size: 0.96rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 2px;
        }

        .upload-info-area p {
            font-size: 0.82rem;
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 6px;
        }

        .format-pill {
            display: inline-block;
            background-color: #EFE2D7;
            color: var(--text-dark);
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 10px;
            border-radius: 999px;
            letter-spacing: 0.3px;
            margin-bottom: 8px;
        }

        .file-status-text {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 10px;
            word-break: break-all;
        }

        .file-status-text.has-file {
            color: #2E7D32;
        }

        .btn-pilih-foto {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background-color: var(--brown-btn);
            color: #FFFFFF;
            padding: 8px 22px;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: background-color 0.16s ease, transform 0.14s ease;
        }

        .btn-pilih-foto:hover {
            background-color: #533320;
            transform: translateY(-1px);
        }

        .btn-submit-full {
            width: 100%;
            height: 46px;
            background-color: var(--brown-btn);
            color: #FFFFFF;
            border: none;
            border-radius: 11px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin-top: 14px;
            box-shadow: 0 4px 12px rgba(107, 68, 46, 0.18);
            transition: background-color 0.16s ease, transform 0.14s ease;
        }

        .btn-submit-full:hover {
            background-color: #533320;
            transform: translateY(-1px);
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

            .ajukan-form-card {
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
                <a href="student_profil.php" class="menu-item"><i class="bi bi-person"></i><span>Profil Saya</span></a>
                <a href="student_ajukan.php" class="menu-item active"><i class="bi bi-send"></i><span>Ajukan Ketidakhadiran</span></a>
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
                <input type="hidden" name="from" value="student_ajukan.php">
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

    <!-- Modal Pengajuan Absen Berhasil Sesuai Desain -->
    <div class="success-modal-backdrop <?= $pengajuanBerhasil ? 'show' : '' ?>" id="successModal" role="dialog" aria-modal="true" aria-labelledby="successModalTitle">
        <div class="success-modal-card">
            <button type="button" class="success-modal-close" id="closeSuccessModalBtn" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>

            <div class="success-check-ring" aria-hidden="true">
                <i class="bi bi-check-lg"></i>
            </div>

            <h2 class="success-modal-title" id="successModalTitle">Pengajuan Absen Berhasil!</h2>
            <p class="success-modal-desc">Pengajuan absen Anda telah terkirim dan sedang menunggu konfirmasi dari admin.</p>

            <a href="student_dashboard.php" class="btn-kembali-beranda">Kembali ke Beranda</a>
        </div>
    </div>

    <main class="main-content">
        <div class="page-top-header">
            <button type="button" class="mobile-menu-btn" id="openSidebarBtn" aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i>
            </button>
            <h1>AJUKAN KETIDAKHADIRAN</h1>
        </div>
        <p class="page-sub-lead">Ajukan ketidakhadiran Anda di sini.</p>

        <?php if ($error !== ''): ?>
            <div class="alert-banner alert-error" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="student_ajukan.php" enctype="multipart/form-data" class="ajukan-form-card" id="formAjukanAbsen">
            <div class="form-block">
                <div class="form-section-title">Jenis Absen</div>
                <div class="radio-inline-group">
                    <label>
                        <input type="radio" name="jenis" value="Sakit" <?= $jenisInput === 'Sakit' ? 'checked' : '' ?> required>
                        <span>Sakit</span>
                    </label>
                    <label>
                        <input type="radio" name="jenis" value="Izin" <?= $jenisInput === 'Izin' ? 'checked' : '' ?>>
                        <span>Izin</span>
                    </label>
                </div>
            </div>

            <div class="form-block">
                <div class="form-section-title">Tanggal Ketidakhadiran</div>
                <div class="date-input-wrap">
                    <span class="date-leading-icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                    <input
                        type="date"
                        name="tanggal"
                        class="input-white-box with-leading-icon"
                        value="<?= htmlspecialchars($tanggalInput, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>
            </div>

            <div class="form-block">
                <div class="form-section-title">Keterangan (Opsional)</div>
                <input
                    type="text"
                    name="keterangan"
                    class="input-white-box"
                    placeholder="Masukkan keterangan..."
                    value="<?= htmlspecialchars($keteranganInput, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-block">
                <div class="form-section-title">Upload Bukti Foto</div>
                <div class="upload-card-box">
                    <div class="upload-preview-frame" id="buktiPreviewFrame">
                        <i class="bi bi-image" id="buktiDefaultIcon"></i>
                        <img id="buktiPreviewImg" alt="Pratinjau Bukti Foto" style="display:none;">
                    </div>
                    <div class="upload-info-area">
                        <h4>Unggah Foto Bukti</h4>
                        <p>Masukkan foto surat keterangan sakit atau bukti izin.</p>
                        <span class="format-pill">JPG · PNG · JPEG</span>
                        <small class="file-status-text" id="fileNameLabel">Wajib melampirkan foto bukti</small>
                        <label for="buktiInput" class="btn-pilih-foto">
                            <i class="bi bi-plus-lg"></i>
                            <span>Pilih Foto</span>
                        </label>
                        <input
                            type="file"
                            id="buktiInput"
                            name="bukti"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            style="display:none;"
                            required
                            onchange="handleBuktiChange(this)"
                        >
                    </div>
                </div>
            </div>

            <button type="submit" name="ajukan_ketidakhadiran" class="btn-submit-full">
                <i class="bi bi-send"></i>
                <span>Ajukan Ketidakhadiran</span>
            </button>
        </form>
    </main>

    <script>
        function handleBuktiChange(input) {
            const label = document.getElementById('fileNameLabel');
            const previewImg = document.getElementById('buktiPreviewImg');
            const defaultIcon = document.getElementById('buktiDefaultIcon');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                label.textContent = "File dipilih: " + file.name;
                label.classList.add('has-file');

                const reader = new FileReader();
                reader.onload = function (ev) {
                    if (previewImg && defaultIcon) {
                        previewImg.src = ev.target.result;
                        previewImg.style.display = 'block';
                        defaultIcon.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            } else {
                label.textContent = "Wajib melampirkan foto bukti";
                label.classList.remove('has-file');
                if (previewImg && defaultIcon) {
                    previewImg.removeAttribute('src');
                    previewImg.style.display = 'none';
                    defaultIcon.style.display = 'block';
                }
            }
        }

        (function () {
            const formAjukan = document.getElementById('formAjukanAbsen');
            const buktiInput = document.getElementById('buktiInput');
            if (formAjukan && buktiInput) {
                formAjukan.addEventListener('submit', function (e) {
                    if (!buktiInput.files || buktiInput.files.length === 0) {
                        e.preventDefault();
                        alert('Silakan unggah foto bukti terlebih dahulu agar pengajuan berhasil.');
                    }
                });
            }
        })();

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

        // Modal Pengajuan Absen Berhasil
        (function () {
            const successModal = document.getElementById('successModal');
            const closeSuccessBtn = document.getElementById('closeSuccessModalBtn');

            function closeSuccessModal() {
                if (!successModal) return;
                successModal.classList.remove('show');
            }

            if (closeSuccessBtn) closeSuccessBtn.addEventListener('click', closeSuccessModal);

            if (successModal) {
                successModal.addEventListener('click', function (e) {
                    if (e.target === successModal) closeSuccessModal();
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && successModal && successModal.classList.contains('show')) {
                    closeSuccessModal();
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