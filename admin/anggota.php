<?php
$page_title  = 'Kelola Data Keanggotaan UKM';
$active_menu = 'anggota';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Proses Tambah / Edit Anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_anggota'])) {
    $id_anggota     = (int)($_POST['id_anggota'] ?? 0);
    $npm            = esc($conn, $_POST['npm'] ?? '');
    $nama_lengkap   = esc($conn, $_POST['nama_lengkap'] ?? '');
    $jenis_kelamin  = esc($conn, $_POST['jenis_kelamin'] ?? 'L');
    $prodi          = esc($conn, $_POST['prodi'] ?? 'Manajemen Informatika');
    $jurusan        = esc($conn, $_POST['jurusan'] ?? 'Teknologi Informasi');
    $angkatan       = (int)($_POST['angkatan'] ?? date('Y'));
    $id_divisi      = (int)($_POST['id_divisi'] ?? 1);
    $id_jabatan     = (int)($_POST['id_jabatan'] ?? 6);
    $no_hp          = esc($conn, $_POST['no_hp'] ?? '');
    $status_anggota = esc($conn, $_POST['status_anggota'] ?? 'Aktif');
    $tanggal_gabung = esc($conn, $_POST['tanggal_gabung'] ?? date('Y-m-d'));

    if ($id_anggota > 0) {
        $sql = "UPDATE anggota SET
                npm='$npm', nama_lengkap='$nama_lengkap', jenis_kelamin='$jenis_kelamin',
                prodi='$prodi', jurusan='$jurusan', angkatan=$angkatan,
                id_divisi=$id_divisi, id_jabatan=$id_jabatan, no_hp='$no_hp',
                status_anggota='$status_anggota', tanggal_gabung='$tanggal_gabung'
                WHERE id_anggota=$id_anggota";
        if (mysqli_query($conn, $sql)) {
            set_flash('success', 'Data anggota berhasil diperbarui.');
        } else {
            set_flash('danger', 'Gagal memperbarui data: ' . mysqli_error($conn));
        }
    } else {
        $sql = "INSERT INTO anggota (npm, nama_lengkap, jenis_kelamin, prodi, jurusan, angkatan, id_divisi, id_jabatan, no_hp, status_anggota, tanggal_gabung)
                VALUES ('$npm', '$nama_lengkap', '$jenis_kelamin', '$prodi', '$jurusan', $angkatan, $id_divisi, $id_jabatan, '$no_hp', '$status_anggota', '$tanggal_gabung')";
        if (mysqli_query($conn, $sql)) {
            $new_id = mysqli_insert_id($conn);
            // Buat akun login otomatis untuk anggota baru dengan username = NPM dan password default 123456
            $hash_default = password_hash('123456', PASSWORD_DEFAULT);
            @mysqli_query($conn, "INSERT IGNORE INTO users (username, password, nama_pengguna, role, id_anggota) VALUES ('$npm', '$hash_default', '$nama_lengkap', 'anggota', $new_id)");
            set_flash('success', 'Data anggota baru berhasil ditambahkan (Akun login otomatis dibuat dengan password default: 123456).');
        } else {
            set_flash('danger', 'Gagal menambahkan anggota (Pastikan NPM belum terdaftar): ' . mysqli_error($conn));
        }
    }
    header('Location: anggota.php');
    exit;
}

// Proses Hapus Anggota
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM anggota WHERE id_anggota = $id_hapus")) {
        set_flash('success', 'Data anggota berhasil dihapus dari database.');
    } else {
        set_flash('danger', 'Gagal menghapus data anggota.');
    }
    header('Location: anggota.php');
    exit;
}

require_once __DIR__ . '/header.php';

// Ambil daftar divisi & jabatan untuk dropdown
$list_divisi  = [];
$res_d = mysqli_query($conn, "SELECT * FROM divisi ORDER BY nama_divisi ASC");
while ($r = mysqli_fetch_assoc($res_d)) $list_divisi[] = $r;

$list_jabatan = [];
$res_j = mysqli_query($conn, "SELECT * FROM jabatan ORDER BY urutan ASC");
while ($r = mysqli_fetch_assoc($res_j)) $list_jabatan[] = $r;

// Cek apakah mode tambah atau edit
$aksi = $_GET['aksi'] ?? '';
$edit_data = null;
if ($aksi === 'edit' && isset($_GET['id'])) {
    $id_edit = (int)$_GET['id'];
    $q_edit = mysqli_query($conn, "SELECT * FROM anggota WHERE id_anggota = $id_edit");
    $edit_data = mysqli_fetch_assoc($q_edit);
}

// Filter & Pencarian
$cari        = esc($conn, $_GET['cari'] ?? '');
$f_divisi    = (int)($_GET['divisi'] ?? 0);
$f_angkatan  = (int)($_GET['angkatan'] ?? 0);

$where = "WHERE 1=1";
if ($cari !== '') {
    $where .= " AND (a.nama_lengkap LIKE '%$cari%' OR a.npm LIKE '%$cari%' OR a.prodi LIKE '%$cari%')";
}
if ($f_divisi > 0) {
    $where .= " AND a.id_divisi = $f_divisi";
}
if ($f_angkatan > 0) {
    $where .= " AND a.angkatan = $f_angkatan";
}

$q_anggota = mysqli_query($conn, "
    SELECT a.*, d.nama_divisi, j.nama_jabatan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    $where
    ORDER BY j.urutan ASC, a.nama_lengkap ASC
");
?>

<?php if ($aksi === 'tambah' || ($aksi === 'edit' && $edit_data)): ?>
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-user-pen" style="color:var(--primary-light);"></i>
            <?= $edit_data ? 'Edit Data Anggota UKM' : 'Tambah Anggota UKM Baru' ?>
        </div>
        <a href="anggota.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-xmark"></i> Batal</a>
    </div>
    <div class="panel-body">
        <form method="POST" action="anggota.php">
            <input type="hidden" name="id_anggota" value="<?= (int)($edit_data['id_anggota'] ?? 0) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">NPM Mahasiswa *</label>
                    <input type="text" name="npm" class="form-control" value="<?= h($edit_data['npm'] ?? '') ?>" placeholder="Contoh: 24781038" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Lengkap Mahasiswa *</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?= h($edit_data['nama_lengkap'] ?? '') ?>" placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" class="form-control" required>
                        <option value="L" <?= (($edit_data['jenis_kelamin'] ?? '') === 'L') ? 'selected' : '' ?>>Laki-laki (L)</option>
                        <option value="P" <?= (($edit_data['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan (P)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Angkatan *</label>
                    <input type="number" name="angkatan" class="form-control" min="2020" max="2030" value="<?= h($edit_data['angkatan'] ?? '2024') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Program Studi *</label>
                    <input type="text" name="prodi" class="form-control" value="<?= h($edit_data['prodi'] ?? 'Manajemen Informatika') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Jurusan *</label>
                    <input type="text" name="jurusan" class="form-control" value="<?= h($edit_data['jurusan'] ?? 'Teknologi Informasi') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Divisi Cabang Olahraga *</label>
                    <select name="id_divisi" class="form-control" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= $d['id_divisi'] ?>" <?= (($edit_data['id_divisi'] ?? 0) == $d['id_divisi']) ? 'selected' : '' ?>>
                                <?= h($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Jabatan di UKM *</label>
                    <select name="id_jabatan" class="form-control" required>
                        <?php foreach ($list_jabatan as $j): ?>
                            <option value="<?= $j['id_jabatan'] ?>" <?= (($edit_data['id_jabatan'] ?? 6) == $j['id_jabatan']) ? 'selected' : '' ?>>
                                <?= h($j['nama_jabatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">No. WhatsApp / HP</label>
                    <input type="text" name="no_hp" class="form-control" value="<?= h($edit_data['no_hp'] ?? '') ?>" placeholder="Contoh: 081278001038">
                </div>

                <div class="form-group">
                    <label class="form-label">Status Keanggotaan *</label>
                    <select name="status_anggota" class="form-control" required>
                        <?php foreach (['Aktif', 'Pasif', 'Alumni'] as $st): ?>
                            <option value="<?= $st ?>" <?= (($edit_data['status_anggota'] ?? 'Aktif') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Bergabung</label>
                    <input type="date" name="tanggal_gabung" class="form-control" value="<?= h($edit_data['tanggal_gabung'] ?? date('Y-m-d')) ?>">
                </div>
            </div>

            <div style="margin-top:12px;display:flex;gap:10px;">
                <button type="submit" name="simpan_anggota" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Data Anggota
                </button>
                <a href="anggota.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-users" style="color:var(--primary-light);"></i> Daftar Anggota UKM Olahraga
        </div>
        <a href="anggota.php?aksi=tambah" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Tambah Anggota
        </a>
    </div>

    <div class="panel-body">
        <!-- FILTER & PENCARIAN -->
        <form method="GET" action="anggota.php" class="filter-bar">
            <input type="text" name="cari" class="form-control" style="max-width:280px;" placeholder="Cari Nama, NPM, atau Prodi..." value="<?= h($cari) ?>">

            <select name="divisi" class="form-control" style="max-width:220px;">
                <option value="0">-- Semua Divisi Olahraga --</option>
                <?php foreach ($list_divisi as $d): ?>
                    <option value="<?= $d['id_divisi'] ?>" <?= ($f_divisi == $d['id_divisi']) ? 'selected' : '' ?>>
                        <?= h($d['nama_divisi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="angkatan" class="form-control" style="max-width:160px;">
                <option value="0">-- Semua Angkatan --</option>
                <?php for ($th = 2026; $th >= 2022; $th--): ?>
                    <option value="<?= $th ?>" <?= ($f_angkatan == $th) ? 'selected' : '' ?>>Angkatan <?= $th ?></option>
                <?php endfor; ?>
            </select>

            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
            <?php if ($cari !== '' || $f_divisi > 0 || $f_angkatan > 0): ?>
                <a href="anggota.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Anggota</th>
                        <th>Prodi / Jurusan</th>
                        <th>Divisi</th>
                        <th>Jabatan</th>
                        <th>Angkatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    if (mysqli_num_rows($q_anggota) === 0):
                    ?>
                        <tr>
                            <td colspan="9" style="text-align:center;padding:28px;color:var(--text-muted);">Tidak ada data anggota yang sesuai dengan pencarian.</td>
                        </tr>
                    <?php else: while ($row = mysqli_fetch_assoc($q_anggota)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= h($row['npm']) ?></strong></td>
                            <td>
                                <strong><?= h($row['nama_lengkap']) ?></strong> (<?= h($row['jenis_kelamin']) ?>)<br>
                                <small style="color:var(--text-muted);"><i class="fa-brands fa-whatsapp"></i> <?= h($row['no_hp'] ?: '-') ?></small>
                            </td>
                            <td>
                                <?= h($row['prodi']) ?><br>
                                <small style="color:var(--text-muted);"><?= h($row['jurusan']) ?></small>
                            </td>
                            <td><span class="badge badge-info"><?= h($row['nama_divisi']) ?></span></td>
                            <td><?= h($row['nama_jabatan']) ?></td>
                            <td><?= h($row['angkatan']) ?></td>
                            <td>
                                <?php if ($row['status_anggota'] === 'Aktif'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php elseif ($row['status_anggota'] === 'Pasif'): ?>
                                    <span class="badge badge-warning">Pasif</span>
                                <?php else: ?>
                                    <span class="badge badge-dark">Alumni</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <a href="anggota.php?aksi=edit&id=<?= $row['id_anggota'] ?>" class="btn btn-outline btn-sm" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="anggota.php?hapus=<?= $row['id_anggota'] ?>" onclick="return confirm('Yakin ingin menghapus anggota <?= h($row['nama_lengkap']) ?>?')" class="btn btn-danger btn-sm" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

