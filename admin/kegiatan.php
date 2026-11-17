<?php
$page_title  = 'Kelola Kegiatan Latihan Rutin & Program Kerja';
$active_menu = 'kegiatan';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Simpan Kegiatan (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kegiatan'])) {
    $id_kegiatan      = (int)($_POST['id_kegiatan'] ?? 0);
    $nama_kegiatan    = esc($conn, $_POST['nama_kegiatan'] ?? '');
    $jenis_kegiatan   = esc($conn, $_POST['jenis_kegiatan'] ?? 'Latihan Rutin');
    $id_divisi_raw    = (int)($_POST['id_divisi'] ?? 0);
    $id_divisi_sql    = $id_divisi_raw > 0 ? $id_divisi_raw : 'NULL';
    $tanggal          = esc($conn, $_POST['tanggal'] ?? date('Y-m-d'));
    $waktu_mulai      = esc($conn, $_POST['waktu_mulai'] ?? '16:00');
    $waktu_selesai    = esc($conn, $_POST['waktu_selesai'] ?? '18:00');
    $lokasi           = esc($conn, $_POST['lokasi'] ?? '');
    $penanggung_jawab = esc($conn, $_POST['penanggung_jawab'] ?? '');
    $status_kegiatan  = esc($conn, $_POST['status_kegiatan'] ?? 'Terjadwal');
    $keterangan       = esc($conn, $_POST['keterangan'] ?? '');

    if ($id_kegiatan > 0) {
        $sql = "UPDATE kegiatan SET
                nama_kegiatan='$nama_kegiatan', jenis_kegiatan='$jenis_kegiatan', id_divisi=$id_divisi_sql,
                tanggal='$tanggal', waktu_mulai='$waktu_mulai', waktu_selesai='$waktu_selesai',
                lokasi='$lokasi', penanggung_jawab='$penanggung_jawab',
                status_kegiatan='$status_kegiatan', keterangan='$keterangan'
                WHERE id_kegiatan=$id_kegiatan";
        mysqli_query($conn, $sql);
        set_flash('success', 'Data kegiatan berhasil diperbarui.');
    } else {
        $sql = "INSERT INTO kegiatan (nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, penanggung_jawab, status_kegiatan, keterangan)
                VALUES ('$nama_kegiatan', '$jenis_kegiatan', $id_divisi_sql, '$tanggal', '$waktu_mulai', '$waktu_selesai', '$lokasi', '$penanggung_jawab', '$status_kegiatan', '$keterangan')";
        mysqli_query($conn, $sql);
        set_flash('success', 'Kegiatan baru berhasil dijadwalkan.');
    }
    header('Location: kegiatan.php');
    exit;
}

// Hapus Kegiatan
if (isset($_GET['hapus'])) {
    $id_del = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM kegiatan WHERE id_kegiatan=$id_del");
    set_flash('success', 'Data kegiatan beserta riwayat absensinya berhasil dihapus.');
    header('Location: kegiatan.php');
    exit;
}

require_once __DIR__ . '/header.php';

$list_divisi = [];
$res_d = mysqli_query($conn, "SELECT * FROM divisi ORDER BY nama_divisi ASC");
while ($r = mysqli_fetch_assoc($res_d)) $list_divisi[] = $r;

$aksi = $_GET['aksi'] ?? '';
$edit_data = null;
if ($aksi === 'edit' && isset($_GET['id'])) {
    $id_ed = (int)$_GET['id'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kegiatan WHERE id_kegiatan=$id_ed"));
}

// Filter jenis kegiatan
$f_jenis = esc($conn, $_GET['jenis'] ?? '');
$where = "WHERE 1=1";
if ($f_jenis !== '') {
    $where .= " AND k.jenis_kegiatan = '$f_jenis'";
}

$q_kegiatan = mysqli_query($conn, "
    SELECT k.*, d.nama_divisi,
           (SELECT COUNT(*) FROM absensi ab WHERE ab.id_kegiatan = k.id_kegiatan) AS total_tercatat,
           (SELECT COUNT(*) FROM absensi ab WHERE ab.id_kegiatan = k.id_kegiatan AND ab.status_kehadiran='Hadir') AS total_hadir
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    $where
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
");
?>

<?php if ($aksi === 'tambah' || ($aksi === 'edit' && $edit_data)): ?>
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-calendar-plus" style="color:var(--primary-light);"></i>
            <?= $edit_data ? 'Edit Jadwal Kegiatan / Program Kerja' : 'Tambah Kegiatan Latihan Rutin / Program Kerja' ?>
        </div>
        <a href="kegiatan.php" class="btn btn-outline btn-sm">Batal</a>
    </div>
    <div class="panel-body">
        <form method="POST" action="kegiatan.php">
            <input type="hidden" name="id_kegiatan" value="<?= (int)($edit_data['id_kegiatan'] ?? 0) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Kegiatan / Latihan *</label>
                    <input type="text" name="nama_kegiatan" class="form-control" value="<?= h($edit_data['nama_kegiatan'] ?? '') ?>" placeholder="Contoh: Latihan Taktik Futsal Mingguan" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Jenis Kegiatan *</label>
                    <select name="jenis_kegiatan" class="form-control" required>
                        <option value="Latihan Rutin" <?= (($edit_data['jenis_kegiatan'] ?? '') === 'Latihan Rutin') ? 'selected' : '' ?>>Latihan Rutin</option>
                        <option value="Program Kerja" <?= (($edit_data['jenis_kegiatan'] ?? '') === 'Program Kerja') ? 'selected' : '' ?>>Program Kerja UKM</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Divisi Cabang Olahraga (Kosongkan bila Umum/Semua Divisi)</label>
                    <select name="id_divisi" class="form-control">
                        <option value="0">-- Seluruh Divisi / Kegiatan Umum UKM --</option>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= $d['id_divisi'] ?>" <?= (($edit_data['id_divisi'] ?? 0) == $d['id_divisi']) ? 'selected' : '' ?>>
                                <?= h($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Pelaksanaan *</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= h($edit_data['tanggal'] ?? date('Y-m-d')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Waktu Mulai *</label>
                    <input type="time" name="waktu_mulai" class="form-control" value="<?= h(substr($edit_data['waktu_mulai'] ?? '16:00', 0, 5)) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Waktu Selesai *</label>
                    <input type="time" name="waktu_selesai" class="form-control" value="<?= h(substr($edit_data['waktu_selesai'] ?? '18:00', 0, 5)) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Lokasi Kegiatan *</label>
                    <input type="text" name="lokasi" class="form-control" value="<?= h($edit_data['lokasi'] ?? 'Lapangan Olahraga Polinela') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Penanggung Jawab (PJ) *</label>
                    <input type="text" name="penanggung_jawab" class="form-control" value="<?= h($edit_data['penanggung_jawab'] ?? $_SESSION['nama_pengguna']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Pelaksanaan *</label>
                    <select name="status_kegiatan" class="form-control">
                        <?php foreach (['Terjadwal', 'Berlangsung', 'Selesai'] as $st): ?>
                            <option value="<?= $st ?>" <?= (($edit_data['status_kegiatan'] ?? 'Terjadwal') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label">Deskripsi / Materi Latihan / Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan agenda atau materi latihan..."><?= h($edit_data['keterangan'] ?? '') ?></textarea>
                </div>
            </div>

            <button type="submit" name="simpan_kegiatan" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Kegiatan
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-calendar-days" style="color:var(--primary-light);"></i> Daftar Kegiatan Latihan Rutin &amp; Program Kerja
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="kegiatan.php" class="btn <?= $f_jenis === '' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Semua</a>
            <a href="kegiatan.php?jenis=Latihan+Rutin" class="btn <?= $f_jenis === 'Latihan Rutin' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Latihan Rutin</a>
            <a href="kegiatan.php?jenis=Program+Kerja" class="btn <?= $f_jenis === 'Program Kerja' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Program Kerja</a>
            <a href="kegiatan.php?aksi=tambah" class="btn btn-accent btn-sm"><i class="fa-solid fa-plus"></i> Tambah Kegiatan</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal &amp; Jam</th>
                    <th>Nama Kegiatan</th>
                    <th>Jenis</th>
                    <th>Divisi</th>
                    <th>Lokasi &amp; PJ</th>
                    <th>Status</th>
                    <th>Rekap Hadir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($k = mysqli_fetch_assoc($q_kegiatan)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <strong><?= tgl_indo($k['tanggal']) ?></strong><br>
                        <small style="color:var(--text-muted);"><?= substr($k['waktu_mulai'], 0, 5) ?> - <?= substr($k['waktu_selesai'], 0, 5) ?> WIB</small>
                    </td>
                    <td>
                        <strong><?= h($k['nama_kegiatan']) ?></strong><br>
                        <small style="color:var(--text-muted);"><?= h($k['keterangan']) ?></small>
                    </td>
                    <td>
                        <?php if ($k['jenis_kegiatan'] === 'Latihan Rutin'): ?>
                            <span class="badge badge-info">Latihan Rutin</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Program Kerja</span>
                        <?php endif; ?>
                    </td>
                    <td><?= h($k['nama_divisi'] ?: 'Seluruh Divisi') ?></td>
                    <td>
                        <?= h($k['lokasi']) ?><br>
                        <small style="color:var(--text-muted);">PJ: <?= h($k['penanggung_jawab']) ?></small>
                    </td>
                    <td>
                        <?php if ($k['status_kegiatan'] === 'Selesai'): ?>
                            <span class="badge badge-success">Selesai</span>
                        <?php elseif ($k['status_kegiatan'] === 'Berlangsung'): ?>
                            <span class="badge badge-warning">Berlangsung</span>
                        <?php else: ?>
                            <span class="badge badge-info">Terjadwal</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="absensi.php?id_kegiatan=<?= $k['id_kegiatan'] ?>" class="btn btn-success btn-sm">
                            <i class="fa-solid fa-clipboard-user"></i> <?= (int)$k['total_hadir'] ?> / <?= (int)$k['total_tercatat'] ?> Hadir
                        </a>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="kegiatan.php?aksi=edit&id=<?= $k['id_kegiatan'] ?>" class="btn btn-outline btn-sm" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="kegiatan.php?hapus=<?= $k['id_kegiatan'] ?>" onclick="return confirm('Hapus kegiatan ini?')" class="btn btn-danger btn-sm" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

