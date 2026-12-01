<?php
/**
 * Portal Depan / Landing Page UKM Olahraga Politeknik Negeri Lampung
 * Sesuai Konsep: Navy Blue, Minimalis, Modern, Bersih, dan Profesional
 * Dilengkapi Logo Resmi UKM Olahraga dan Integrasi Penuh Database MySQL (PDO).
 */

require_once __DIR__ . '/config/database.php';

// Ambil ringkasan statistik nyata dari database untuk ditampilkan di halaman beranda
try {
    $totalAnggota  = (int)$pdo->query("SELECT COUNT(*) FROM anggota WHERE status_keanggotaan = 'Aktif'")->fetchColumn();
    $totalDivisi   = (int)$pdo->query("SELECT COUNT(*) FROM divisi")->fetchColumn();
    $totalKegiatan = (int)$pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn();
    $totalPrestasi = (int)$pdo->query("SELECT COUNT(*) FROM prestasi")->fetchColumn();

    // Ambil daftar divisi dan hitung anggota aktif per divisi
    $divisiList = $pdo->query("
        SELECT d.*, COUNT(a.id_anggota) AS jumlah_anggota
        FROM divisi d
        LEFT JOIN anggota a ON d.id_divisi = a.id_divisi AND a.status_keanggotaan = 'Aktif'
        GROUP BY d.id_divisi
        ORDER BY d.id_divisi ASC
    ")->fetchAll();

    // Ambil prestasi terbaru (maksimal 4)
    $prestasiTerbaru = $pdo->query("
        SELECT p.*, d.nama_divisi
        FROM prestasi p
        LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
        ORDER BY p.tanggal_prestasi DESC
        LIMIT 4
    ")->fetchAll();

    // Ambil kegiatan / agenda mendatang (maksimal 4)
    $kegiatanMendatang = $pdo->query("
        SELECT k.*, d.nama_divisi
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        ORDER BY k.tanggal DESC
        LIMIT 4
    ")->fetchAll();
} catch (PDOException $e) {
    die(renderDatabaseErrorPage($e->getMessage()));
}

// Helper untuk icon emoji cabang olahraga berdasarkan nama/kode divisi
function getCaborIcon($kode, $nama) {
    $text = strtolower($kode . ' ' . $nama);
    if (strpos($text, 'futsal') !== false || strpos($text, 'sepak') !== false) {
        return '⚽';
    } elseif (strpos($text, 'basket') !== false) {
        return '🏀';
    } elseif (strpos($text, 'badminton') !== false || strpos($text, 'bulu tangkis') !== false) {
        return '🏸';
    } elseif (strpos($text, 'voli') !== false) {
        return '🏐';
    } elseif (strpos($text, 'silat') !== false || strpos($text, 'bela diri') !== false) {
        return '🥋';
    } elseif (strpos($text, 'tenis meja') !== false || strpos($text, 'pingpong') !== false) {
        return '🏓';
    } elseif (strpos($text, 'catur') !== false) {
        return '♟️';
    }
    return '🏅';
}

$logoUrl   = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : 'assets/img/logo-ukm-olahraga.png';
$heroBgUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/img/hero-ukm-olahraga.jpg' : 'assets/img/hero-ukm-olahraga.jpg';
$cssUrl    = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/css/style.css?v=' . time() : 'assets/css/style.css?v=' . time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UKM OLAHRAGA - Politeknik Negeri Lampung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $cssUrl ?>">
    <style>
        /* ==========================================================================
           LANDING PAGE MASTER STYLESHEET (UKM OLAHRAGA POLINELA)
           Tema: Navy Blue, Bersih, Modern, Terstruktur, Responsif
           ========================================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            scroll-behavior: smooth;
        }
        body.landing-body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .landing-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            width: 100%;
        }

        /* 1. NAVBAR PORTAL */
        .landing-navbar {
            background: #0f172a;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .nav-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .landing-brand-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .landing-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #ffffff;
            text-decoration: none;
        }
        .landing-logo-img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            flex-shrink: 0;
            border-radius: 50%;
        }
        .brand-title {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.5px;
            color: #ffffff;
            line-height: 1.2;
        }
        .brand-sub {
            display: block;
            font-size: 11.5px;
            color: #93c5fd;
            font-weight: 500;
        }
        .landing-nav-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #ffffff;
            padding: 8px;
            border-radius: 8px;
            cursor: pointer;
        }
        .landing-links {
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .landing-links a:not(.btn) {
            color: #cbd5e1;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .landing-links a:not(.btn):hover {
            color: #38bdf8;
        }
        .btn-portal-login {
            background: #2563eb;
            color: #ffffff !important;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }
        .btn-portal-login:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.45);
        }

        /* 2. HERO SECTION */
        .landing-hero {
            background-color: #090d16;
            color: #ffffff;
            padding: 68px 0 76px;
            position: relative;
            overflow: hidden;
        }
        .watermark-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url('<?= $heroBgUrl ?>') no-repeat center 72%;
            background-size: cover;
            pointer-events: none;
            z-index: 0;
        }
        .watermark-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(105deg, rgba(9, 13, 22, 0.88) 0%, rgba(15, 23, 42, 0.72) 48%, rgba(15, 23, 42, 0.48) 100%);
            pointer-events: none;
            z-index: 1;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 48px;
            align-items: center;
            position: relative;
            z-index: 2;
        }
        .hero-brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(30, 58, 138, 0.5);
            border: 1px solid rgba(59, 130, 246, 0.45);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            color: #93c5fd;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }
        .hero-logo-mini {
            width: 22px;
            height: 22px;
            object-fit: contain;
            border-radius: 50%;
        }
        .hero-text h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 38px;
            font-weight: 800;
            line-height: 1.22;
            color: #ffffff;
            margin: 0 0 18px;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 14px rgba(0, 0, 0, 0.45);
        }
        .hero-text p {
            font-size: 15px;
            color: #e2e8f0;
            line-height: 1.7;
            margin: 0 0 32px;
            max-width: 580px;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.45);
        }
        .hero-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .btn-hero-primary {
            background: #2563eb;
            color: #ffffff;
            padding: 13px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            border: 1px solid #3b82f6;
        }
        .btn-hero-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.5);
        }
        .btn-hero-outline {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.24);
            padding: 13px 22px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        .btn-hero-outline:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.45);
            transform: translateY(-2px);
        }

        /* 3. HERO STAT CARDS (4 CARDS) */
        .hero-stats-panel {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .hero-stat-card {
            background: rgba(15, 23, 42, 0.58);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 14px;
            padding: 20px 18px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: all 0.2s ease;
        }
        .hero-stat-card:hover {
            transform: translateY(-3px);
            background: rgba(15, 23, 42, 0.72);
            border-color: rgba(255, 255, 255, 0.34);
        }
        .hero-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(96, 165, 250, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .hero-stat-num {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.1;
        }
        .hero-stat-title {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #93c5fd;
            margin-top: 3px;
        }
        .hero-stat-desc {
            display: block;
            font-size: 11.5px;
            color: #cbd5e1;
            margin-top: 2px;
        }

        /* 4. SECTION HEADING & BADGES */
        .landing-section {
            padding: 72px 0;
        }
        .landing-section-alt {
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        .section-heading {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 46px;
        }
        .section-heading-left {
            margin-bottom: 24px;
        }
        .section-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            color: #2563eb;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 4px 12px;
            border-radius: 999px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .section-heading h2, .section-heading-left h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 10px;
        }
        .section-heading p, .section-heading-left p {
            font-size: 14.5px;
            color: #64748b;
            line-height: 1.6;
            margin: 0;
        }

        /* 5. CABOR CARD GRID (3 KOLOM DESKTOP) */
        .landing-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }
        .cabor-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 26px;
            box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.2s ease;
        }
        .cabor-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px -4px rgba(15, 23, 42, 0.1);
            border-color: #cbd5e1;
        }
        .cabor-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .cabor-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        .cabor-title {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .cabor-desc {
            font-size: 13.5px;
            color: #64748b;
            line-height: 1.6;
            margin: 0 0 20px;
            flex-grow: 1;
        }
        .cabor-schedule-box {
            padding: 10px 14px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #334155;
        }

        /* 6. AGENDA & PRESTASI SPLIT 2 */
        .landing-split-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 36px;
        }
        .agenda-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            gap: 16px;
            align-items: flex-start;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: all 0.15s ease;
        }
        .agenda-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        .agenda-date-box {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #0f172a, #1e3a8a);
            color: #ffffff;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            text-align: center;
        }
        .agenda-date-box .day {
            font-size: 18px;
            font-weight: 700;
            line-height: 1;
        }
        .agenda-date-box .month {
            font-size: 10.5px;
            text-transform: uppercase;
            color: #93c5fd;
            margin-top: 3px;
        }
        .agenda-info h4 {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 3px;
        }
        .agenda-info p {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
        }

        .prestasi-item-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            gap: 16px;
            align-items: center;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: all 0.15s ease;
        }
        .prestasi-item-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        .prestasi-thumb {
            width: 64px;
            height: 64px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
        }
        .prestasi-trophy-placeholder {
            width: 64px;
            height: 64px;
            border-radius: 10px;
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }
        .prestasi-info {
            flex-grow: 1;
        }
        .prestasi-info h4 {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 3px;
        }
        .prestasi-info p {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
        }

        /* BADGES */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .badge-primary {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
        }
        .badge-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .badge-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .badge-info {
            background: #f0f9ff;
            color: #0284c7;
            border: 1px solid #bae6fd;
        }

        /* 7. FOOTER PORTAL */
        .landing-footer {
            background: #0f172a;
            color: #94a3b8;
            padding: 32px 0;
            font-size: 13.5px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        /* 8. RESPONSIVE MEDIA QUERIES */
        @media (max-width: 992px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 36px;
            }
            .landing-grid-3 {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            .landing-split-2 {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .landing-links {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: flex-start;
                padding-top: 14px;
                gap: 12px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
            .landing-links.open {
                display: flex;
            }
            .landing-links a:not(.btn) {
                width: 100%;
                padding: 8px 0;
            }
            .landing-links .btn-portal-login {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
            .landing-nav-toggle {
                display: inline-flex;
            }
            .watermark-hero::before {
                background-position: center 65%;
            }
        }

        @media (max-width: 768px) {
            .landing-section {
                padding: 48px 0;
            }
            .hero-text h1 {
                font-size: 28px;
            }
            .landing-grid-3 {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .hero-stats-panel {
                gap: 12px;
            }
            .section-heading h2, .section-heading-left h2 {
                font-size: 22px;
            }
        }

        @media (max-width: 480px) {
            .landing-container {
                padding: 0 16px;
            }
            .hero-text h1 {
                font-size: 24px;
            }
            .hero-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .btn-hero-primary, .btn-hero-outline {
                width: 100%;
                justify-content: center;
            }
            .hero-stats-panel {
                grid-template-columns: 1fr;
            }
            .agenda-card {
                flex-direction: column;
            }
            .agenda-date-box {
                width: 100%;
                height: 42px;
                flex-direction: row;
                gap: 8px;
            }
        }
    </style>
</head>
<body class="landing-body">
    <!-- Navbar Beranda -->
    <header class="landing-navbar">
        <div class="landing-container nav-flex">
            <div class="landing-brand-wrap">
                <a href="<?= BASE_URL ?>/index.php" class="landing-brand">
                    <img src="<?= $logoUrl ?>" alt="Logo UKM Olahraga" class="landing-logo-img">
                    <div>
                        <span class="brand-title">UKM OLAHRAGA</span>
                        <span class="brand-sub">Politeknik Negeri Lampung</span>
                    </div>
                </a>
                <button type="button" class="landing-nav-toggle" id="landingNavToggle" aria-label="Menu Navigasi">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
            </div>

            <nav class="landing-links" id="landingLinks">
                <a href="#beranda">Beranda</a>
                <a href="#divisi">Divisi Olahraga</a>
                <a href="#proker">Program Kerja</a>
                <a href="#prestasi">Prestasi</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php $dashUrl = ($_SESSION['role'] === 'admin') ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/anggota/dashboard.php'; ?>
                    <a href="<?= $dashUrl ?>" class="btn-portal-login">Dashboard Saya &rarr;</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-portal-login">Login Sistem &rarr;</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Hero Section dengan Background Navy Gradient & Watermark Logo UKM Olahraga Transparan -->
    <section class="landing-hero watermark-hero" id="beranda">
        <div class="landing-container hero-grid">
            <div class="hero-text">
                <div class="hero-brand-badge">
                    <img src="<?= $logoUrl ?>" alt="Logo UKM" class="hero-logo-mini">
                    <span>UKM OLAHRAGA POLITEKNIK NEGERI LAMPUNG</span>
                </div>
                <h1>Wadah Prestasi, Solidaritas, &amp; Sportivitas Mahasiswa Kampus</h1>
                <p>Sistem Informasi Manajemen terintegrasi untuk mengelola data anggota per cabang olahraga, jadwal latihan rutin, kepanitiaan program kerja, pencatatan absensi, dokumentasi, dan arsip prestasi kejuaraan.</p>
                <div class="hero-actions">
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        <?php $dashUrl = ($_SESSION['role'] === 'admin') ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/anggota/dashboard.php'; ?>
                        <a href="<?= $dashUrl ?>" class="btn-hero-primary">
                            <span>Buka Dashboard Saya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn-hero-primary">
                            <span>Masuk Sebagai Pengurus / Anggota</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    <?php endif; ?>
                    <a href="#divisi" class="btn-hero-outline">
                        <span>Jelajahi Divisi Cabang Olahraga</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    </a>
                </div>
            </div>

            <!-- 4 Kartu Statistik Beranda -->
            <div class="hero-stats-panel" id="statistik">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">👥</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalAnggota ?></span>
                        <span class="hero-stat-title">Anggota Aktif</span>
                        <span class="hero-stat-desc">Mahasiswa Terdaftar</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">🏆</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalDivisi ?></span>
                        <span class="hero-stat-title">Divisi Cabor</span>
                        <span class="hero-stat-desc">Cabang Binaan Kampus</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">📅</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalKegiatan ?></span>
                        <span class="hero-stat-title">Program Kerja &amp; Agenda</span>
                        <span class="hero-stat-desc">Kegiatan Terjadwal</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">🥇</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalPrestasi ?></span>
                        <span class="hero-stat-title">Prestasi Kejuaraan</span>
                        <span class="hero-stat-desc">Pencapaian Mahasiswa</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Divisi Cabang Olahraga (Grid 3 Kolom) -->
    <section class="landing-section" id="divisi">
        <div class="landing-container">
            <div class="section-heading">
                <span class="section-badge">DIVISI CABANG OLAHRAGA</span>
                <h2>Cabang Olahraga Binaan UKM</h2>
                <p>Setiap divisi memiliki jadwal latihan rutin terstruktur dan koordinator pengurus masing-masing.</p>
            </div>
            <div class="landing-grid-3">
                <?php foreach ($divisiList as $div): ?>
                    <div class="cabor-card">
                        <div>
                            <div class="cabor-card-header">
                                <div class="cabor-icon-box">
                                    <?= getCaborIcon($div['kode_divisi'], $div['nama_divisi']) ?>
                                </div>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <span class="badge badge-info"><?= e($div['kode_divisi']) ?></span>
                                    <span class="badge badge-primary"><?= (int)$div['jumlah_anggota'] ?> Anggota</span>
                                </div>
                            </div>
                            <h3 class="cabor-title"><?= e($div['nama_divisi']) ?></h3>
                            <p class="cabor-desc"><?= e($div['deskripsi'] ?: 'Divisi pembinaan prestasi dan kebugaran mahasiswa.') ?></p>
                        </div>
                        <div class="cabor-schedule-box">
                            <span>📅</span>
                            <span><strong>Jadwal:</strong> <?= e($div['jadwal_rutin'] ?: 'Menyesuaikan agenda pengurus') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Agenda Kegiatan & Prestasi dengan Foto Dokumentasi -->
    <section class="landing-section landing-section-alt" id="proker">
        <div class="landing-container">
            <div class="landing-split-2">
                <!-- Kolom Kiri: Agenda & Program Kerja -->
                <div>
                    <div class="section-heading-left">
                        <span class="section-badge">AGENDA &amp; PROGRAM KERJA</span>
                        <h2>Kegiatan &amp; Latihan Terbaru</h2>
                        <p>Aktivitas kepengurusan, latihan gabungan, dan turnamen mendatang.</p>
                    </div>
                    <div>
                        <?php if (empty($kegiatanMendatang)): ?>
                            <div class="empty-state" style="padding:32px 20px;text-align:center;color:#64748b;">
                                <div style="font-size:32px;margin-bottom:8px;">📅</div>
                                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Belum Ada Agenda Terdekat</div>
                                <div style="font-size:13px;">Agenda kegiatan baru akan segera diumumkan oleh pengurus.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($kegiatanMendatang as $keg): ?>
                                <div class="agenda-card">
                                    <div class="agenda-date-box">
                                        <span class="day"><?= date('d', strtotime($keg['tanggal'])) ?></span>
                                        <span class="month"><?= date('M Y', strtotime($keg['tanggal'])) ?></span>
                                    </div>
                                    <div class="agenda-info" style="flex-grow:1;">
                                        <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
                                            <span class="badge badge-primary"><?= e($keg['jenis_kegiatan']) ?></span>
                                            <span class="badge badge-secondary"><?= e($keg['nama_divisi'] ?? 'Semua Divisi') ?></span>
                                        </div>
                                        <h4><?= e($keg['nama_kegiatan']) ?></h4>
                                        <p>📍 <?= e($keg['lokasi']) ?> &bull; ⏰ <?= substr($keg['waktu_mulai'], 0, 5) ?> - <?= substr($keg['waktu_selesai'], 0, 5) ?> WIB</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Kolom Kanan: Prestasi Kejuaraan & Dokumentasi -->
                <div id="prestasi">
                    <div class="section-heading-left">
                        <span class="section-badge">HALL OF FAME</span>
                        <h2>Pencapaian &amp; Dokumentasi Prestasi</h2>
                        <p>Catatan medali dan torehan prestasi atlet mahasiswa UKM Olahraga.</p>
                    </div>
                    <div>
                        <?php if (empty($prestasiTerbaru)): ?>
                            <div class="empty-state" style="padding:32px 20px;text-align:center;color:#64748b;">
                                <div style="font-size:32px;margin-bottom:8px;">🏆</div>
                                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Belum Ada Data Prestasi</div>
                                <div style="font-size:13px;">Arsip prestasi kejuaraan akan ditampilkan di sini.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($prestasiTerbaru as $pres): ?>
                                <div class="prestasi-item-card">
                                    <?php if (!empty($pres['foto_dokumentasi']) && file_exists(__DIR__ . '/uploads/prestasi/' . $pres['foto_dokumentasi'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" alt="Dokumentasi Prestasi" class="prestasi-thumb">
                                    <?php else: ?>
                                        <div class="prestasi-trophy-placeholder">🏆</div>
                                    <?php endif; ?>
                                    <div class="prestasi-info">
                                        <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
                                            <span class="badge badge-success"><?= e($pres['peringkat']) ?></span>
                                            <span class="badge badge-info">Tingkat <?= e($pres['tingkat_kompetisi']) ?></span>
                                            <?php if (!empty($pres['nama_divisi'])): ?>
                                                <span class="badge badge-secondary"><?= e($pres['nama_divisi']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h4><?= e($pres['nama_prestasi']) ?></h4>
                                        <p><strong><?= e($pres['nama_peraih']) ?></strong> &bull; <?= e($pres['nama_kompetisi']) ?> (<?= format_tanggal($pres['tanggal_prestasi']) ?>)</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Landing -->
    <footer class="landing-footer">
        <div class="landing-container footer-inner">
            <div style="display:flex;align-items:center;gap:12px;">
                <img src="<?= $logoUrl ?>" alt="Logo UKM Olahraga" style="width:36px;height:36px;object-fit:contain;">
                <div>
                    <strong style="color:#ffffff;display:block;font-size:14px;">UKM OLAHRAGA POLITEKNIK NEGERI LAMPUNG</strong>
                    <span style="font-size:12.5px;color:#94a3b8;">&copy; <?= date('Y') ?> UKM Olahraga Polinela. Hak Cipta Dilindungi.</span>
                </div>
            </div>
            <div style="font-size:12.5px;color:#64748b;">
                PHP Native &bull; MySQL &bull; Vanilla JavaScript
            </div>
        </div>
    </footer>

    <!-- Script Hamburger Toggle Responsive -->
    <script>
        const navToggle = document.getElementById('landingNavToggle');
        const navLinks = document.getElementById('landingLinks');
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function () {
                navLinks.classList.toggle('open');
            });
            navLinks.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    navLinks.classList.remove('open');
                });
            });
        }
    </script>
</body>
</html>
