<?php
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

$page_title  = $page_title ?? 'Dashboard Sistem';
$active_menu = $active_menu ?? 'dashboard';
$flash       = get_flash();
$inisial     = strtoupper(substr($_SESSION['nama_pengguna'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($page_title) ?> - SIM UKM Olahraga Polinela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="app-layout">
    <!-- SIDEBAR NAVIGASI ADMIN -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="../assets/img/logo_polinela.svg" alt="Logo Polinela" style="width:42px;height:42px;flex-shrink:0;">
            <div class="brand-text">
                <strong style="font-size:14px;color:#fff;letter-spacing:0.02em;">SIAKAD UKM OLAHRAGA</strong>
                <span>Politeknik Negeri Lampung</span>
            </div>
        </div>

        <nav class="sidebar-menu">
            <div class="menu-label">Menu Utama</div>
            <a href="dashboard.php" class="menu-item <?= $active_menu === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard Utama</span>
            </a>

            <div class="menu-label">Master &amp; Keanggotaan</div>
            <a href="anggota.php" class="menu-item <?= $active_menu === 'anggota' ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Data Anggota UKM</span>
            </a>
            <a href="divisi.php" class="menu-item <?= $active_menu === 'divisi' ? 'active' : '' ?>">
                <i class="fa-solid fa-futbol"></i>
                <span>Divisi &amp; Jabatan</span>
            </a>

            <div class="menu-label">Kegiatan &amp; Absensi</div>
            <a href="kegiatan.php" class="menu-item <?= $active_menu === 'kegiatan' ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Jadwal &amp; Program Kerja</span>
            </a>
            <a href="absensi.php" class="menu-item <?= $active_menu === 'absensi' ? 'active' : '' ?>">
                <i class="fa-solid fa-clipboard-user"></i>
                <span>Absensi Kegiatan</span>
            </a>

            <div class="menu-label">Capaian &amp; Arsip</div>
            <a href="prestasi.php" class="menu-item <?= $active_menu === 'prestasi' ? 'active' : '' ?>">
                <i class="fa-solid fa-medal"></i>
                <span>Data Prestasi</span>
            </a>
            <a href="dokumentasi.php" class="menu-item <?= $active_menu === 'dokumentasi' ? 'active' : '' ?>">
                <i class="fa-solid fa-camera-retro"></i>
                <span>Dokumentasi Kegiatan</span>
            </a>

            <div class="menu-label">Laporan &amp; Pengujian</div>
            <a href="laporan.php" class="menu-item <?= $active_menu === 'laporan' ? 'active' : '' ?>">
                <i class="fa-solid fa-print"></i>
                <span>Cetak Laporan &amp; Rekap</span>
            </a>
            <a href="../index.php" class="menu-item" target="_blank">
                <i class="fa-solid fa-globe"></i>
                <span>Lihat Website Publik</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../logout.php" class="btn btn-danger" style="width:100%;">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar (Logout)
            </a>
        </div>
    </aside>

    <!-- AREA KONTEN UTAMA -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-title">
                <h1><?= h($page_title) ?></h1>
            </div>

            <div class="topbar-user">
                <div class="user-pill">
                    <div class="user-avatar"><?= h($inisial) ?></div>
                    <div>
                        <div style="font-weight:700;font-size:13px;line-height:1.2;"><?= h($_SESSION['nama_pengguna']) ?></div>
                        <small style="color:var(--text-muted);font-size:11.5px;">Pengurus / Administrator</small>
                    </div>
                </div>
            </div>
        </header>

        <main class="content-area">
            <?php if ($flash): ?>
                <div class="alert alert-<?= h($flash['tipe']) ?> no-print">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= h($flash['pesan']) ?></span>
                </div>
            <?php endif; ?>

