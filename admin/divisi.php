<?php
$page_title  = 'Kelola Divisi Cabang Olahraga & Jabatan';
$active_menu = 'divisi';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Simpan Divisi (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_divisi'])) {
    $id_divisi      = (int)($_POST['id_divisi'] ?? 0);
    $nama_divisi    = esc($conn, $_POST['nama_divisi'] ?? '');
    $jadwal_latihan = esc($conn, $_POST['jadwal_latihan'] ?? '');
    $lokasi_latihan = esc($conn, $_POST['lokasi_latihan'] ?? '');
    $deskripsi      = esc($conn, $_POST['deskripsi'] ?? '');
    $ikon           = esc($conn, $_POST['ikon'] ?? 'fa-futbol');

    if ($id_divisi > 0) {
        $sql = "UPDATE divisi SET nama_divisi='$nama_divisi', jadwal_latihan='$jadwal_latihan', lokasi_latihan='$lokasi_latihan', deskripsi='$deskripsi', ikon='$ikon' WHERE id_divisi=$id_divisi";
        mysqli_query($conn, $sql);
        set_flash('success', 'Data divisi olahraga berhasil diperbarui.');
    } else {
        $sql = "INSERT INTO divisi (nama_divisi, jadwal_latihan, lokasi_latihan, deskripsi, ikon) VALUES ('$nama_divisi', '$jadwal_latihan', '$lokasi_latihan', '$deskripsi', '$ikon')";
        mysqli_query($conn, $sql);
        set_flash('success', 'Divisi olahraga baru berhasil ditambahkan.');
    }
    header('Location: divisi.php');
    exit;
}

// Hapus Divisi
if (isset($_GET['hapus_divisi'])) {
    $id_del = (int)$_GET['hapus_divisi'];
    if (@mysqli_query($conn, "DELETE FROM divisi WHERE id_divisi=$id_del")) {
        set_flash('success', 'Divisi berhasil dihapus.');
    } else {
        set_flash('danger', 'Divisi tidak dapat dihapus karena masih memiliki anggota aktif.');
    }
    header('Location: divisi.php');
    exit;
}

// Simpan Jabatan Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_jabatan'])) {
    $nama_jabatan = esc($conn, $_POST['nama_jabatan'] ?? '');
    $urutan       = (int)($_POST['urutan'] ?? 10);
    if ($nama_jabatan !== '') {
        mysqli_query($conn, "INSERT INTO jabatan (nama_jabatan, urutan) VALUES ('$nama_jabatan', $urutan)");
        set_flash('success', 'Jabatan baru berhasil ditambahkan.');
    }
    header('Location: divisi.php');
    exit;
}

// Hapus Jabatan
if (isset($_GET['hapus_jabatan'])) {
    $id_j = (int)$_GET['hapus_jabatan'];
    if (@mysqli_query($conn, "DELETE FROM jabatan WHERE id_jabatan=$id_j")) {
        set_flash('success', 'Jabatan berhasil dihapus.');
    } else {
        set_flash('danger', 'Jabatan sedang digunakan oleh data anggota.');
    }
    header('Location: divisi.php');
    exit;
}

require_once __DIR__ . '/header.php';

$edit_div = null;
if (isset($_GET['edit_divisi'])) {
    $id_ed = (int)$_GET['edit_divisi'];
    $edit_div = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM divisi WHERE id_divisi=$id_ed"));
}

$q_div = mysqli_query($conn, "SELECT d.*, (SELECT COUNT(*) FROM anggota a WHERE a.id_divisi=d.id_divisi) AS jml_anggota FROM divisi d ORDER BY d.id_divisi ASC");
$q_jab = mysqli_query($conn, "SELECT j.*, (SELECT COUNT(*) FROM anggota a WHERE a.id_jabatan=j.id_jabatan) AS jml_anggota FROM jabatan j ORDER BY j.urutan ASC");
?>

<div style="display:grid;grid-template-columns:1.35fr 0.65fr;gap:24px;">
    <!-- KOLOM KIRI: DIVISI OLAHRAGA -->
    <div>
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">
                    <i class="fa-solid fa-futbol" style="color:var(--primary-light);"></i>
                    <?= $edit_div ? 'Edit Divisi Cabang Olahraga' : 'Tambah Divisi Cabang Olahraga' ?>
                </div>
                <?php if ($edit_div): ?>
                    <a href="divisi.php" class="btn btn-outline btn-sm">Batal Edit</a>
                <?php endif; ?>
            </div>
            <div class="panel-body">
                <form method="POST" action="divisi.php">
                    <input type="hidden" name="id_divisi" value="<?= (int)($edit_div['id_divisi'] ?? 0) ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Nama Divisi / Cabang Olahraga *</label>
                            <input type="text" name="nama_divisi" class="form-control" value="<?= h($edit_div['nama_divisi'] ?? '') ?>" placeholder="Contoh: Futsal & Sepak Bola" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ikon FontAwesome</label>
                            <select name="ikon" class="form-control">
                                <?php
                                $icons = [
                                    'fa-futbol' => 'Sepak Bola / Futsal',
                                    'fa-basketball' => 'Bola Basket',
                                    'fa-volleyball' => 'Bola Voli',
                                    'fa-table-tennis-paddle-ball' => 'Tenis Meja / Raket',
                                    'fa-hand-fist' => 'Bela Diri / Silat / Karate',
                                    'fa-dumbbell' => 'Atletik / Kebugaran',
                                    'fa-person-running' => 'Lari / Futsal / Umum'
                                ];
                                foreach ($icons as $k => $lbl):
                                ?>
                                    <option value="<?= $k ?>" <?= (($edit_div['ikon'] ?? '') === $k) ? 'selected' : '' ?>><?= $lbl ?> (<?= $k ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jadwal Latihan Rutin *</label>
                            <input type="text" name="jadwal_latihan" class="form-control" value="<?= h($edit_div['jadwal_latihan'] ?? '') ?>" placeholder="Contoh: Selasa & Kamis, 16:00 WIB" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lokasi Latihan *</label>
                            <input type="text" name="lokasi_latihan" class="form-control" value="<?= h($edit_div['lokasi_latihan'] ?? '') ?>" placeholder="Contoh: Lapangan Polinela" required>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Deskripsi Singkat Divisi</label>
                            <textarea name="deskripsi" class="form-control" rows="2" placeholder="Penjelasan pembinaan divisi..."><?= h($edit_div['deskripsi'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="simpan_divisi" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> <?= $edit_div ? 'Simpan Perubahan' : 'Tambah Divisi' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fa-solid fa-list"></i> Daftar Divisi UKM Olahraga</div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Divisi</th>
                            <th>Jadwal &amp; Lokasi</th>
                            <th>Anggota</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($d = mysqli_fetch_assoc($q_div)): ?>
                        <tr>
                            <td>
                                <strong><i class="fa-solid <?= h($d['ikon']) ?>" style="color:var(--primary-light);margin-right:6px;"></i> <?= h($d['nama_divisi']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= h($d['deskripsi']) ?></small>
                            </td>
                            <td>
                                <?= h($d['jadwal_latihan']) ?><br>
                                <small style="color:var(--text-muted);"><i class="fa-solid fa-location-dot"></i> <?= h($d['lokasi_latihan']) ?></small>
                            </td>
                            <td><span class="badge badge-info"><?= (int)$d['jml_anggota'] ?> Orang</span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <a href="divisi.php?edit_divisi=<?= $d['id_divisi'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
                                    <a href="divisi.php?hapus_divisi=<?= $d['id_divisi'] ?>" onclick="return confirm('Hapus divisi ini?')" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: JABATAN ORGANISASI -->
    <div>
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fa-solid fa-sitemap" style="color:var(--accent);"></i> Tambah Jabatan</div>
            </div>
            <div class="panel-body">
                <form method="POST" action="divisi.php">
                    <div class="form-group">
                        <label class="form-label">Nama Jabatan *</label>
                        <input type="text" name="nama_jabatan" class="form-control" placeholder="Contoh: Humas / Pelatih" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Urutan Struktur</label>
                        <input type="number" name="urutan" class="form-control" value="7" min="1" max="20">
                    </div>
                    <button type="submit" name="simpan_jabatan" class="btn btn-accent" style="width:100%;">
                        <i class="fa-solid fa-plus"></i> Simpan Jabatan
                    </button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">Struktur Jabatan UKM</div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Nama Jabatan</th>
                            <th>Jml</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($j = mysqli_fetch_assoc($q_jab)): ?>
                        <tr>
                            <td><?= (int)$j['urutan'] ?></td>
                            <td><strong><?= h($j['nama_jabatan']) ?></strong></td>
                            <td><span class="badge badge-success"><?= (int)$j['jml_anggota'] ?></span></td>
                            <td>
                                <a href="divisi.php?hapus_jabatan=<?= $j['id_jabatan'] ?>" onclick="return confirm('Hapus jabatan ini?')" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

