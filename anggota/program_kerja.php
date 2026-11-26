<?php
/**
 * Halaman Program Kerja Kepengurusan Angkatan 2024 (Portal Anggota)
 * Menampilkan daftar seluruh program kerja kepengurusan periode Angkatan 2024,
 * jadwal pelaksanaan, target kegiatan, status, serta rekap kehadiran & kontribusi pribadi anggota.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Program Kerja Angkatan 2024';
$activeMenu = 'progja';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);

// Ambil Periode Kepengurusan Angkatan 2024
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan WHERE angkatan = '2024' ORDER BY id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
$idPeriode = (int)($periodeAktif['id_periode'] ?? 1);

// Filter
$statusFilter = trim($_GET['status'] ?? '');
$divisiFilter = (int)($_GET['id_divisi'] ?? 0);
$keyword      = trim($_GET['q'] ?? '');

$where = ["p.id_periode = :id_periode"];
$params = [':id_periode' => $idPeriode];

if ($statusFilter !== '') {
    $where[] = "p.status = :status";
    $params[':status'] = $statusFilter;
}
if ($divisiFilter > 0) {
    $where[] = "p.id_divisi = :div";
    $params[':div'] = $divisiFilter;
}
if ($keyword !== '') {
    $where[] = "(p.nama_progja LIKE :kw1 OR p.kode_progja LIKE :kw2 OR p.penanggung_jawab LIKE :kw3 OR p.lokasi LIKE :kw4)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
    $params[':kw4'] = "%{$keyword}%";
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Ambil Daftar Program Kerja beserta status absensi anggota login
$stmtList = $pdo->prepare("
    SELECT p.*, d.nama_divisi,
           ab.status_kehadiran AS my_status_kehadiran,
           ab.keterangan AS my_keterangan,
           ab.waktu_absen AS my_waktu_absen
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN absensi ab ON ab.id_anggota = :id_agt
        AND (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan))
    {$whereSql}
    ORDER BY p.tanggal_mulai ASC, p.id_progja ASC
");
$params[':id_agt'] = $idAnggota;
$stmtList->execute($params);
$prokerList = $stmtList->fetchAll();

// Hitung Statistik Kontribusi Pribadi Anggota Login
$stmtStat = $pdo->prepare("
    SELECT
        COUNT(DISTINCT p.id_progja) AS total_proker_evaluasi,
        SUM(CASE WHEN ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS my_hadir,
        SUM(CASE WHEN ab.status_kehadiran = 'Izin'  THEN 1 ELSE 0 END) AS my_izin,
        SUM(CASE WHEN ab.status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS my_sakit,
        SUM(CASE WHEN ab.status_kehadiran = 'Alpa'  THEN 1 ELSE 0 END) AS my_alpa
    FROM program_kerja p
    LEFT JOIN absensi ab ON ab.id_anggota = :id_agt
        AND (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan))
    WHERE p.id_periode = :id_per AND p.status IN ('Sedang Terlaksana', 'Terlaksana')
");
$stmtStat->execute([':id_agt' => $idAnggota, ':id_per' => $idPeriode]);
$myStats = $stmtStat->fetch() ?: ['total_proker_evaluasi' => 0, 'my_hadir' => 0, 'my_izin' => 0, 'my_sakit' => 0, 'my_alpa' => 0];

$totalEvaluasi = (int)$myStats['total_proker_evaluasi'];
$myHadir = (int)$myStats['my_hadir'];
$myPersen = $totalEvaluasi > 0 ? round(($myHadir / $totalEvaluasi) * 100, 1) : 0;

if ($totalEvaluasi === 0) {
    $myKategori = 'Belum Ada Kegiatan';
    $myKatBadge = 'badge-secondary';
} elseif ($myPersen >= 80) {
    $myKategori = 'Sangat Aktif';
    $myKatBadge = 'badge-success';
} elseif ($myPersen >= 60) {
    $myKategori = 'Aktif';
    $myKatBadge = 'badge-primary';
} elseif ($myPersen > 0 || ((int)$myStats['my_izin'] + (int)$myStats['my_sakit'] > 0)) {
    $myKategori = 'Kurang Aktif';
    $myKatBadge = 'badge-warning';
} else {
    $myKategori = 'Tidak Hadir';
    $myKatBadge = 'badge-danger';
}

$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<!-- Banner Program Kerja Kepengurusan Angkatan 2024 -->
<div class="card" style="margin-bottom:24px;background:linear-gradient(135deg, #0f172a 0%, #172554 60%, #1e3a8a 100%);color:#ffffff;border:1px solid rgba(59,130,246,0.25);">
    <div class="card-body" style="padding:24px 28px;">
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <div style="width:54px;height:54px;border-radius:12px;background:rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,0.16);flex-shrink:0;">
                <img src="<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png" alt="Logo UKM" style="width:40px;height:40px;object-fit:contain;">
            </div>
            <div>
                <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.9px;color:#93c5fd;font-weight:700;">Kepengurusan UKM Olahraga Polinela</div>
                <h2 style="color:#ffffff;margin:2px 0 6px;font-size:21px;"><?= e($periodeAktif['nama_periode'] ?? 'Program Kerja Angkatan 2024') ?></h2>
                <div style="font-size:13px;color:#cbd5e1;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span>Periode Angkatan: <strong>2024 (2026/2027)</strong></span>
                    <span style="color:rgba(255,255,255,0.35);">&bull;</span>
                    <span>Status: <strong>Aktif Berjalan</strong></span>
                    <span style="color:rgba(255,255,255,0.35);">&bull;</span>
                    <span class="badge badge-primary" style="padding:3px 10px;font-size:11.5px;">
                        <i class="fa-solid fa-chart-line"></i> Tingkat Keaktifan Anda: <?= $myKategori ?> (<?= $myPersen ?>%)
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kartu Statistik Kontribusi Pribadi Saya -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Proker Angkatan 2024</span>
            <span class="stat-value"><?= count($prokerList) ?></span>
            <span class="stat-desc"><?= $totalEvaluasi ?> kegiatan telah/sedang berjalan</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Kehadiran Saya (Hadir)</span>
            <span class="stat-value" style="color:#34d399;"><?= $myHadir ?></span>
            <span class="stat-desc"><?= $myPersen ?>% dari seluruh proker berjalan</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin &amp; Sakit Saya</span>
            <span class="stat-value" style="color:#fbbf24;"><?= (int)$myStats['my_izin'] + (int)$myStats['my_sakit'] ?></span>
            <span class="stat-desc">Izin: <?= (int)$myStats['my_izin'] ?> &bull; Sakit: <?= (int)$myStats['my_sakit'] ?></span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Status Keaktifan Saya</span>
            <span class="stat-value" style="font-size:18px;margin-top:4px;">
                <span class="badge <?= $myKatBadge ?>" style="font-size:13px;padding:6px 12px;"><?= $myKategori ?></span>
            </span>
            <span class="stat-desc">Berdasarkan arsip absensi resmi</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-award"></i>
        </div>
    </div>
</div>

<!-- Filter Program Kerja -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <form method="GET" action="program_kerja.php" class="filter-bar" style="margin-bottom:0;">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Program Kerja</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Nama program kerja, lokasi, atau penanggung jawab..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="status">Status Pelaksanaan</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua Status --</option>
                    <option value="Belum Terlaksana" <?= $statusFilter === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                    <option value="Sedang Terlaksana" <?= $statusFilter === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana</option>
                    <option value="Terlaksana" <?= $statusFilter === 'Terlaksana' ? 'selected' : '' ?>>Terlaksana (Selesai)</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="id_divisi">Divisi Olahraga</label>
                <select id="id_divisi" name="id_divisi" class="form-control">
                    <option value="0">-- Semua Divisi / Umum --</option>
                    <?php foreach ($divisiOptions as $dv): ?>
                        <option value="<?= (int)$dv['id_divisi'] ?>" <?= $divisiFilter === (int)$dv['id_divisi'] ? 'selected' : '' ?>>
                            <?= e($dv['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="action-btns" style="align-self:flex-end;">
                <button type="submit" class="btn btn-navy">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
                <a href="program_kerja.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Program Kerja -->
<div class="card" style="padding:0;">
    <div class="card-header" style="padding:20px 24px;margin-bottom:0;">
        <div>
            <h3 class="card-title">Daftar Agenda Program Kerja Angkatan 2024</h3>
            <p class="card-subtitle">Jadwal resmi, penanggung jawab, target pelaksanaan, dan status kehadiran Anda.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:48px;text-align:center;">No</th>
                    <th>Program Kerja &amp; Target</th>
                    <th>Divisi &amp; PJ</th>
                    <th>Jadwal Pelaksanaan</th>
                    <th>Lokasi</th>
                    <th>Status Proker</th>
                    <th>Status Kehadiran Saya</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prokerList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:36px;color:#94a3b8;">
                            Tidak ada program kerja yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prokerList as $i => $pk): ?>
                        <?php
                        $stPrk = $pk['status'];
                        $badgePrk = 'badge-secondary';
                        if ($stPrk === 'Belum Terlaksana') $badgePrk = 'badge-warning';
                        elseif ($stPrk === 'Sedang Terlaksana') $badgePrk = 'badge-primary';
                        elseif ($stPrk === 'Terlaksana') $badgePrk = 'badge-success';

                        $mySt = $pk['my_status_kehadiran'];
                        ?>
                        <tr>
                            <td style="text-align:center;color:#94a3b8;font-weight:600;"><?= $i + 1 ?></td>
                            <td style="min-width:240px;">
                                <div style="font-size:11px;font-family:monospace;background:rgba(37,99,235,0.15);color:#60a5fa;border:1px solid rgba(59,130,246,0.3);padding:2px 8px;border-radius:5px;display:inline-block;font-weight:600;margin-bottom:5px;">
                                    <?= e($pk['kode_progja']) ?>
                                </div>
                                <div style="font-weight:700;color:#f8fafc;font-size:14px;">
                                    <?= e($pk['nama_progja']) ?>
                                </div>
                                <?php if (!empty($pk['target_kegiatan'])): ?>
                                    <div style="font-size:12px;color:#94a3b8;margin-top:4px;display:flex;align-items:flex-start;gap:6px;">
                                        <i class="fa-solid fa-bullseye" style="color:#64748b;font-size:11px;margin-top:3px;"></i>
                                        <span><?= e($pk['target_kegiatan']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= $pk['nama_divisi'] ? e($pk['nama_divisi']) : 'Tingkat UKM (Umum)' ?></span>
                                <div style="font-size:12px;color:#cbd5e1;margin-top:4px;">
                                    PJ: <strong><?= e($pk['penanggung_jawab']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:13px;color:#f1f5f9;">
                                    <?= format_tanggal($pk['tanggal_mulai']) ?>
                                </div>
                                <?php if ($pk['tanggal_selesai'] !== $pk['tanggal_mulai']): ?>
                                    <div style="font-size:11.5px;color:#94a3b8;margin-top:2px;">
                                        s/d <?= format_tanggal($pk['tanggal_selesai']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size:13px;color:#cbd5e1;display:inline-flex;align-items:center;gap:6px;">
                                    <i class="fa-solid fa-location-dot" style="color:#64748b;font-size:12px;"></i>
                                    <span><?= e($pk['lokasi']) ?></span>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $badgePrk ?>">
                                    <?= e($stPrk) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($mySt === 'Hadir'): ?>
                                    <span class="badge badge-success" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-check"></i> Anda Hadir
                                    </span>
                                    <?php if (!empty($pk['my_keterangan'])): ?>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">
                                            Tugas: <?= e($pk['my_keterangan']) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php elseif ($mySt === 'Izin'): ?>
                                    <span class="badge badge-warning" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-envelope"></i> Izin
                                    </span>
                                <?php elseif ($mySt === 'Sakit'): ?>
                                    <span class="badge badge-info" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-notes-medical"></i> Sakit
                                    </span>
                                <?php elseif ($mySt === 'Alpa'): ?>
                                    <span class="badge badge-danger" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-xmark"></i> Alpa
                                    </span>
                                <?php else: ?>
                                    <?php if ($stPrk === 'Belum Terlaksana'): ?>
                                        <span style="font-size:12px;color:#64748b;display:inline-flex;align-items:center;gap:5px;">
                                            <i class="fa-solid fa-clock"></i> Belum Berlangsung
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Belum Tercatat</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
