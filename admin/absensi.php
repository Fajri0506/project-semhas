<?php
$page_title  = 'Kelola Absensi Latihan Rutin & Program Kerja';
$active_menu = 'absensi';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Proses Simpan Absensi Massal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_absensi'])) {
    $id_kegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $status_arr  = $_POST['status'] ?? [];
    $ket_arr     = $_POST['keterangan'] ?? [];

    if ($id_kegiatan > 0 && is_array($status_arr)) {
        $berhasil = 0;
        foreach ($status_arr as $id_anggota => $status_kehadiran) {
            $id_agt = (int)$id_anggota;
            $st     = esc($conn, $status_kehadiran);
            $ket    = esc($conn, $ket_arr[$id_anggota] ?? '');

            $sql = "INSERT INTO absensi (id_kegiatan, id_anggota, status_kehadiran, keterangan)
                    VALUES ($id_kegiatan, $id_agt, '$st', '$ket')
                    ON DUPLICATE KEY UPDATE status_kehadiran='$st', keterangan='$ket', waktu_catat=CURRENT_TIMESTAMP";
            if (mysqli_query($conn, $sql)) {
                $berhasil++;
            }
        }
        set_flash('success', "Data absensi kegiatan berhasil disimpan ($berhasil anggota tercatat).");
    }
    header("Location: absensi.php?id_kegiatan=$id_kegiatan");
    exit;
}

require_once __DIR__ . '/header.php';

// Ambil semua daftar kegiatan untuk dipilih
$list_kegiatan = [];
$res_k = mysqli_query($conn, "
    SELECT k.*, d.nama_divisi
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
");
while ($rk = mysqli_fetch_assoc($res_k)) {
    $list_kegiatan[] = $rk;
}

// Kegiatan aktif yang sedang dipilih
$id_kegiatan_pilih = (int)($_GET['id_kegiatan'] ?? ($list_kegiatan[0]['id_kegiatan'] ?? 0));
$kegiatan_aktif = null;
foreach ($list_kegiatan as $item) {
    if ((int)$item['id_kegiatan'] === $id_kegiatan_pilih) {
        $kegiatan_aktif = $item;
        break;
    }
}

// Ambil data anggota yang relevan (jika kegiatan punya id_divisi spesifik, prioritaskan anggota divisi tsb, atau tampilkan semua bila dipilih)
$tampilkan_semua = isset($_GET['semua_anggota']) ? true : false;
$where_agt = "WHERE a.status_anggota='Aktif'";
if ($kegiatan_aktif && !empty($kegiatan_aktif['id_divisi']) && !$tampilkan_semua) {
    $id_div_keg = (int)$kegiatan_aktif['id_divisi'];
    $where_agt .= " AND (a.id_divisi = $id_div_keg OR a.id_jabatan IN (1,2,3,4))";
}

$q_peserta = mysqli_query($conn, "
    SELECT a.*, d.nama_divisi, j.nama_jabatan,
           ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_catat
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON (ab.id_anggota = a.id_anggota AND ab.id_kegiatan = $id_kegiatan_pilih)
    $where_agt
    ORDER BY d.nama_divisi ASC, a.nama_lengkap ASC
");

// Hitung statistik absensi kegiatan ini
$rekap = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
$res_stat = mysqli_query($conn, "SELECT status_kehadiran, COUNT(*) AS jml FROM absensi WHERE id_kegiatan=$id_kegiatan_pilih GROUP BY status_kehadiran");
while ($rs = mysqli_fetch_assoc($res_stat)) {
    $rekap[$rs['status_kehadiran']] = (int)$rs['jml'];
}
?>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-clipboard-user" style="color:var(--primary-light);"></i> Pilih Kegiatan Latihan Rutin / Program Kerja
        </div>
    </div>
    <div class="panel-body">
        <form method="GET" action="absensi.php" class="filter-bar" style="margin-bottom:0;">
            <select name="id_kegiatan" class="form-control" style="max-width:560px;" onchange="this.form.submit()">
                <?php foreach ($list_kegiatan as $k): ?>
                    <option value="<?= $k['id_kegiatan'] ?>" <?= ($id_kegiatan_pilih == $k['id_kegiatan']) ? 'selected' : '' ?>>
                        [<?= h($k['jenis_kegiatan']) ?>] <?= tgl_indo($k['tanggal']) ?> - <?= h($k['nama_kegiatan']) ?> (<?= h($k['nama_divisi'] ?: 'Semua Divisi') ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($kegiatan_aktif && !empty($kegiatan_aktif['id_divisi'])): ?>
                <?php if (!$tampilkan_semua): ?>
                    <a href="absensi.php?id_kegiatan=<?= $id_kegiatan_pilih ?>&semua_anggota=1" class="btn btn-outline">
                        <i class="fa-solid fa-users"></i> Tampilkan Seluruh Anggota UKM
                    </a>
                <?php else: ?>
                    <a href="absensi.php?id_kegiatan=<?= $id_kegiatan_pilih ?>" class="btn btn-outline">
                        <i class="fa-solid fa-filter"></i> Hanya Anggota Divisi Terkait
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($kegiatan_aktif): ?>
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Hadir</h4>
            <div class="stat-num" style="color:var(--success);"><?= $rekap['Hadir'] ?></div>
            <small>Anggota Hadir</small>
        </div>
        <div class="stat-icon" style="background:var(--success-soft);color:var(--success);"><i class="fa-solid fa-check"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h4>Izin</h4>
            <div class="stat-num" style="color:var(--info);"><?= $rekap['Izin'] ?></div>
            <small>Dengan Konfirmasi</small>
        </div>
        <div class="stat-icon" style="background:var(--info-soft);color:var(--info);"><i class="fa-solid fa-envelope-open-text"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h4>Sakit</h4>
            <div class="stat-num" style="color:var(--warning);"><?= $rekap['Sakit'] ?></div>
            <small>Berhalangan Sakit</small>
        </div>
        <div class="stat-icon" style="background:var(--warning-soft);color:var(--warning);"><i class="fa-solid fa-notes-medical"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h4>Alpa (Tanpa Keterangan)</h4>
            <div class="stat-num" style="color:var(--danger);"><?= $rekap['Alpa'] ?></div>
            <small>Tidak Hadir</small>
        </div>
        <div class="stat-icon" style="background:var(--danger-soft);color:var(--danger);"><i class="fa-solid fa-xmark"></i></div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <div class="panel-title">
                Formulir Pencatatan Absensi: <?= h($kegiatan_aktif['nama_kegiatan']) ?>
            </div>
            <small style="color:var(--text-muted);">
                Kategori: <strong><?= h($kegiatan_aktif['jenis_kegiatan']) ?></strong> &bull;
                Tanggal: <strong><?= tgl_indo($kegiatan_aktif['tanggal']) ?></strong> &bull;
                Lokasi: <strong><?= h($kegiatan_aktif['lokasi']) ?></strong>
            </small>
        </div>
        <button type="button" onclick="setSemuaHadir()" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-check-double"></i> Tandai Semua Hadir
        </button>
    </div>

    <div class="panel-body">
        <form method="POST" action="absensi.php">
            <input type="hidden" name="id_kegiatan" value="<?= $id_kegiatan_pilih ?>">

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NPM</th>
                            <th>Nama Anggota</th>
                            <th>Divisi &amp; Jabatan</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan / Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($p = mysqli_fetch_assoc($q_peserta)): 
                            $st_sekarang = $p['status_kehadiran'] ?: 'Hadir';
                            $id_agt = (int)$p['id_anggota'];
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= h($p['npm']) ?></strong></td>
                            <td>
                                <strong><?= h($p['nama_lengkap']) ?></strong>
                                <?php if ($p['status_kehadiran']): ?>
                                    <br><span class="badge badge-success" style="font-size:10.5px;">Sudah Tercatat</span>
                                <?php else: ?>
                                    <br><span class="badge badge-dark" style="font-size:10.5px;">Belum Disimpan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= h($p['nama_divisi']) ?></span><br>
                                <small style="color:var(--text-muted);"><?= h($p['nama_jabatan']) ?></small>
                            </td>
                            <td>
                                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                                    <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $opsi): ?>
                                        <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;font-weight:600;font-size:13px;">
                                            <input type="radio" class="radio-status" name="status[<?= $id_agt ?>]" value="<?= $opsi ?>" <?= ($st_sekarang === $opsi) ? 'checked' : '' ?>>
                                            <?= $opsi ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="keterangan[<?= $id_agt ?>]" class="form-control" style="padding:6px 10px;font-size:13px;" value="<?= h($p['ket_absen'] ?? '') ?>" placeholder="Catatan opsional...">
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:20px;display:flex;justify-content:flex-end;">
                <button type="submit" name="simpan_absensi" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Data Absensi Kegiatan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function setSemuaHadir() {
    const radios = document.querySelectorAll('input.radio-status[value="Hadir"]');
    radios.forEach(r => r.checked = true);
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>

