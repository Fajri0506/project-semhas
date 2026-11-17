<?php
/**
 * Manajemen Divisi Cabang Olahraga (CRUD Divisi + Lihat Anggota per Divisi)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Divisi Olahraga';
$activeMenu = 'divisi';

// Proses Tambah / Edit / Hapus Divisi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $kode   = strtoupper(trim($_POST['kode_divisi'] ?? ''));
        $nama   = trim($_POST['nama_divisi'] ?? '');
        $jadwal = trim($_POST['jadwal_rutin'] ?? '');
        $desk   = trim($_POST['deskripsi'] ?? '');

        if ($kode === '' || $nama === '') {
            set_flash('danger', 'Kode divisi dan nama divisi wajib diisi.');
        } else {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM divisi WHERE kode_divisi = :kode");
            $cek->execute([':kode' => $kode]);
            if ((int)$cek->fetchColumn() > 0) {
                set_flash('danger', 'Kode divisi sudah digunakan.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO divisi (kode_divisi, nama_divisi, jadwal_rutin, deskripsi) VALUES (:k, :n, :j, :d)");
                $stmt->execute([':k' => $kode, ':n' => $nama, ':j' => $jadwal, ':d' => $desk]);
                set_flash('success', 'Divisi "' . $nama . '" berhasil ditambahkan.');
            }
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'update') {
        $id     = (int)($_POST['id_divisi'] ?? 0);
        $kode   = strtoupper(trim($_POST['kode_divisi'] ?? ''));
        $nama   = trim($_POST['nama_divisi'] ?? '');
        $jadwal = trim($_POST['jadwal_rutin'] ?? '');
        $desk   = trim($_POST['deskripsi'] ?? '');

        if ($id > 0 && $kode !== '' && $nama !== '') {
            $stmt = $pdo->prepare("UPDATE divisi SET kode_divisi = :k, nama_divisi = :n, jadwal_rutin = :j, deskripsi = :d WHERE id_divisi = :id");
            $stmt->execute([':k' => $kode, ':n' => $nama, ':j' => $jadwal, ':d' => $desk, ':id' => $id]);
            set_flash('success', 'Data divisi "' . $nama . '" berhasil diperbarui.');
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_divisi'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM divisi WHERE id_divisi = :id");
            $del->execute([':id' => $id]);
            set_flash('success', 'Divisi berhasil dihapus.');
        }
        header('Location: index.php');
        exit;
    }
}

// Mode Edit
$editRow = null;
if (!empty($_GET['edit'])) {
    $stmtEdit = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id");
    $stmtEdit->execute([':id' => (int)$_GET['edit']]);
    $editRow = $stmtEdit->fetch();
}

// Mode Lihat Anggota Berdasarkan Divisi
$viewDivisi = null;
$anggotaDivisi = [];
if (!empty($_GET['lihat_anggota'])) {
    $idLihat = (int)$_GET['lihat_anggota'];
    $stDiv = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id");
    $stDiv->execute([':id' => $idLihat]);
    $viewDivisi = $stDiv->fetch();

    if ($viewDivisi) {
        $stAgt = $pdo->prepare("
            SELECT a.*, j.nama_jabatan
            FROM anggota a
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE a.id_divisi = :id
            ORDER BY j.level_urutan ASC, a.nama_lengkap ASC
        ");
        $stAgt->execute([':id' => $idLihat]);
        $anggotaDivisi = $stAgt->fetchAll();
    }
}

$divisiList = $pdo->query("
    SELECT d.*, COUNT(a.id_anggota) AS total_anggota
    FROM divisi d
    LEFT JOIN anggota a ON d.id_divisi = a.id_divisi
    GROUP BY d.id_divisi
    ORDER BY d.id_divisi ASC
")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen Divisi Cabang Olahraga</h2>
        <p>Kelola daftar cabang olahraga UKM, jadwal latihan rutin, dan lihat daftar anggota di setiap divisi.</p>
    </div>
</div>

<?php if ($viewDivisi): ?>
    <div class="card" style="border-color:#3b82f6;">
        <div class="card-header">
            <h3 class="card-title">Daftar Anggota: <?= e($viewDivisi['nama_divisi']) ?> (<?= count($anggotaDivisi) ?> Orang)</h3>
            <a href="index.php" class="btn btn-sm btn-outline">Tutup Tampilan Anggota</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Anggota</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan</th>
                        <th>Angkatan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaDivisi)): ?>
                        <tr><td colspan="7" style="text-align:center;">Belum ada anggota pada divisi ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($anggotaDivisi as $i => $ag): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($ag['kode_anggota']) ?></td>
                                <td><?= e($ag['npm']) ?></td>
                                <td><strong><?= e($ag['nama_lengkap']) ?></strong></td>
                                <td><span class="badge badge-info"><?= e($ag['nama_jabatan'] ?? '-') ?></span></td>
                                <td><?= e((string)$ag['angkatan']) ?></td>
                                <td><span class="badge badge-success"><?= e($ag['status_keanggotaan']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.6fr; align-items: start;">
    <!-- Form Tambah / Edit Divisi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $editRow ? 'Ubah Data Divisi' : 'Tambah Divisi Baru' ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id_divisi" value="<?= (int)$editRow['id_divisi'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="kode_divisi">Kode Divisi *</label>
                    <input type="text" id="kode_divisi" name="kode_divisi" class="form-control" placeholder="Contoh: DIV-ATLETIK" value="<?= e($editRow['kode_divisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_divisi">Nama Divisi Cabang Olahraga *</label>
                    <input type="text" id="nama_divisi" name="nama_divisi" class="form-control" placeholder="Contoh: Divisi Atletik" value="<?= e($editRow['nama_divisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="jadwal_rutin">Jadwal Latihan Rutin</label>
                    <input type="text" id="jadwal_rutin" name="jadwal_rutin" class="form-control" placeholder="Contoh: Selasa & Jumat, 16:00 - 18:00 WIB" value="<?= e($editRow['jadwal_rutin'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Divisi</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Keterangan singkat cabang olahraga..."><?= e($editRow['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="action-btns">
                    <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Divisi' ?></button>
                    <?php if ($editRow): ?>
                        <a href="index.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Divisi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Divisi UKM Olahraga</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Divisi &amp; Jadwal</th>
                        <th>Jumlah Anggota</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($divisiList as $div): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= e($div['kode_divisi']) ?></span></td>
                            <td>
                                <strong><?= e($div['nama_divisi']) ?></strong>
                                <div style="font-size:12px;color:#0284c7;margin-top:2px;">Jadwal: <?= e($div['jadwal_rutin'] ?: '-') ?></div>
                                <div style="font-size:12px;color:#64748b;"><?= e($div['deskripsi']) ?></div>
                            </td>
                            <td>
                                <a href="index.php?lihat_anggota=<?= (int)$div['id_divisi'] ?>" class="badge badge-primary">
                                    <?= (int)$div['total_anggota'] ?> Anggota (Lihat)
                                </a>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?edit=<?= (int)$div['id_divisi'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Hapus divisi <?= e(addslashes($div['nama_divisi'])) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_divisi" value="<?= (int)$div['id_divisi'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

