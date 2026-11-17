<?php
$page_title  = 'Kelola Data Prestasi Anggota & UKM';
$active_menu = 'prestasi';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Simpan Prestasi (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_prestasi'])) {
    $id_prestasi   = (int)($_POST['id_prestasi'] ?? 0);
    $nama_lomba    = esc($conn, $_POST['nama_lomba'] ?? '');
    $peringkat     = esc($conn, $_POST['peringkat'] ?? '');
    $tingkat       = esc($conn, $_POST['tingkat'] ?? 'Provinsi');
    $id_divisi     = (int)($_POST['id_divisi'] ?? 1);
    $id_agt_raw    = (int)($_POST['id_anggota'] ?? 0);
    $id_agt_sql    = $id_agt_raw > 0 ? $id_agt_raw : 'NULL';
    $nama_peraih   = esc($conn, $_POST['nama_peraih'] ?? '');
    $tahun         = (int)($_POST['tahun'] ?? date('Y'));
    $penyelenggara = esc($conn, $_POST['penyelenggara'] ?? '');
    $keterangan    = esc($conn, $_POST['keterangan'] ?? '');

    if ($id_prestasi > 0) {
        $sql = "UPDATE prestasi SET
                nama_lomba='$nama_lomba', peringkat='$peringkat', tingkat='$tingkat',
                id_divisi=$id_divisi, id_anggota=$id_agt_sql, nama_peraih='$nama_peraih',
                tahun=$tahun, penyelenggara='$penyelenggara', keterangan='$keterangan'
                WHERE id_prestasi=$id_prestasi";
        mysqli_query($conn, $sql);
        set_flash('success', 'Data prestasi berhasil diperbarui.');
    } else {
        $sql = "INSERT INTO prestasi (nama_lomba, peringkat, tingkat, id_divisi, id_anggota, nama_peraih, tahun, penyelenggara, keterangan)
                VALUES ('$nama_lomba', '$peringkat', '$tingkat', $id_divisi, $id_agt_sql, '$nama_peraih', $tahun, '$penyelenggara', '$keterangan')";
        mysqli_query($conn, $sql);
        set_flash('success', 'Data prestasi baru berhasil disimpan.');
    }
    header('Location: prestasi.php');
    exit;
}

// Hapus Prestasi
if (isset($_GET['hapus'])) {
    $id_del = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM prestasi WHERE id_prestasi=$id_del");
    set_flash('success', 'Data prestasi berhasil dihapus.');
    header('Location: prestasi.php');
    exit;
}

require_once __DIR__ . '/header.php';

$list_divisi = [];
$res_d = mysqli_query($conn, "SELECT * FROM divisi ORDER BY nama_divisi ASC");
while ($r = mysqli_fetch_assoc($res_d)) $list_divisi[] = $r;

$list_anggota = [];
$res_a = mysqli_query($conn, "SELECT id_anggota, npm, nama_lengkap FROM anggota ORDER BY nama_lengkap ASC");
while ($r = mysqli_fetch_assoc($res_a)) $list_anggota[] = $r;

$aksi = $_GET['aksi'] ?? '';
$edit_data = null;
if ($aksi === 'edit' && isset($_GET['id'])) {
    $id_ed = (int)$_GET['id'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM prestasi WHERE id_prestasi=$id_ed"));
}

$q_prestasi = mysqli_query($conn, "
    SELECT p.*, d.nama_divisi, a.npm
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    ORDER BY p.tahun DESC, p.id_prestasi DESC
");
?>

<?php if ($aksi === 'tambah' || ($aksi === 'edit' && $edit_data)): ?>
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-medal" style="color:var(--accent);"></i>
            <?= $edit_data ? 'Edit Data Prestasi UKM' : 'Tambah Data Prestasi Baru' ?>
        </div>
        <a href="prestasi.php" class="btn btn-outline btn-sm">Batal</a>
    </div>
    <div class="panel-body">
        <form method="POST" action="prestasi.php">
            <input type="hidden" name="id_prestasi" value="<?= (int)($edit_data['id_prestasi'] ?? 0) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Kejuaraan / Turnamen / Lomba *</label>
                    <input type="text" name="nama_lomba" class="form-control" value="<?= h($edit_data['nama_lomba'] ?? '') ?>" placeholder="Contoh: PORSENI Politeknik Se-Indonesia" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Peringkat / Capaian Juara *</label>
                    <input type="text" name="peringkat" class="form-control" value="<?= h($edit_data['peringkat'] ?? '') ?>" placeholder="Contoh: Juara 1 (Medali Emas)" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tingkat Kejuaraan *</label>
                    <select name="tingkat" class="form-control" required>
                        <?php foreach (['Kampus', 'Kota/Kabupaten', 'Provinsi', 'Regional/Sumatera', 'Nasional', 'Internasional'] as $tk): ?>
                            <option value="<?= $tk ?>" <?= (($edit_data['tingkat'] ?? 'Provinsi') === $tk) ? 'selected' : '' ?>><?= $tk ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Divisi Cabang Olahraga *</label>
                    <select name="id_divisi" class="form-control" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= $d['id_divisi'] ?>" <?= (($edit_data['id_divisi'] ?? 1) == $d['id_divisi']) ? 'selected' : '' ?>>
                                <?= h($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Peraih / Tim Atlet *</label>
                    <input type="text" name="nama_peraih" class="form-control" value="<?= h($edit_data['nama_peraih'] ?? '') ?>" placeholder="Contoh: Tim Futsal Putra Polinela / Nama Atlet" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Perwakilan Anggota Utama (Opsional)</label>
                    <select name="id_anggota" class="form-control">
                        <option value="0">-- Pilih Perwakilan Anggota --</option>
                        <?php foreach ($list_anggota as $a): ?>
                            <option value="<?= $a['id_anggota'] ?>" <?= (($edit_data['id_anggota'] ?? 0) == $a['id_anggota']) ? 'selected' : '' ?>>
                                <?= h($a['npm']) ?> - <?= h($a['nama_lengkap']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tahun Perolehan *</label>
                    <input type="number" name="tahun" class="form-control" min="2020" max="2030" value="<?= h($edit_data['tahun'] ?? date('Y')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Instansi Penyelenggara *</label>
                    <input type="text" name="penyelenggara" class="form-control" value="<?= h($edit_data['penyelenggara'] ?? '') ?>" placeholder="Contoh: Dispora Provinsi Lampung" required>
                </div>

                <div class="form-group full-width">
                    <label class="form-label">Keterangan / Detail Kemenangan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan skor atau kategori pertandingan..."><?= h($edit_data['keterangan'] ?? '') ?></textarea>
                </div>
            </div>

            <button type="submit" name="simpan_prestasi" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Data Prestasi
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-trophy" style="color:var(--accent);"></i> Daftar Prestasi UKM Olahraga Polinela
        </div>
        <a href="prestasi.php?aksi=tambah" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Tambah Prestasi
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tahun</th>
                    <th>Nama Kejuaraan &amp; Penyelenggara</th>
                    <th>Peringkat</th>
                    <th>Tingkat</th>
                    <th>Divisi</th>
                    <th>Peraih / Atlet</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($p = mysqli_fetch_assoc($q_prestasi)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= h($p['tahun']) ?></strong></td>
                    <td>
                        <strong><?= h($p['nama_lomba']) ?></strong><br>
                        <small style="color:var(--text-muted);"><i class="fa-solid fa-building-columns"></i> <?= h($p['penyelenggara']) ?> &bull; <?= h($p['keterangan']) ?></small>
                    </td>
                    <td><span class="badge badge-warning"><i class="fa-solid fa-medal"></i> <?= h($p['peringkat']) ?></span></td>
                    <td><span class="badge badge-info"><?= h($p['tingkat']) ?></span></td>
                    <td><?= h($p['nama_divisi']) ?></td>
                    <td><?= h($p['nama_peraih']) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="prestasi.php?aksi=edit&id=<?= $p['id_prestasi'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
                            <a href="prestasi.php?hapus=<?= $p['id_prestasi'] ?>" onclick="return confirm('Hapus data prestasi ini?')" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

