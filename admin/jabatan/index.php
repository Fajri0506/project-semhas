<?php
/**
 * Manajemen Jabatan Organisasi UKM Olahraga (CRUD Jabatan + Lihat Anggota per Jabatan)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Struktur Jabatan';
$activeMenu = 'jabatan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama  = trim($_POST['nama_jabatan'] ?? '');
        $level = (int)($_POST['level_urutan'] ?? 10);
        $desk  = trim($_POST['deskripsi'] ?? '');

        if ($nama !== '') {
            $stmt = $pdo->prepare("INSERT INTO jabatan (nama_jabatan, level_urutan, deskripsi) VALUES (:n, :l, :d)");
            $stmt->execute([':n' => $nama, ':l' => $level, ':d' => $desk]);
            set_flash('success', 'Jabatan "' . $nama . '" berhasil ditambahkan.');
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'update') {
        $id    = (int)($_POST['id_jabatan'] ?? 0);
        $nama  = trim($_POST['nama_jabatan'] ?? '');
        $level = (int)($_POST['level_urutan'] ?? 10);
        $desk  = trim($_POST['deskripsi'] ?? '');

        if ($id > 0 && $nama !== '') {
            $stmt = $pdo->prepare("UPDATE jabatan SET nama_jabatan = :n, level_urutan = :l, deskripsi = :d WHERE id_jabatan = :id");
            $stmt->execute([':n' => $nama, ':l' => $level, ':d' => $desk, ':id' => $id]);
            set_flash('success', 'Jabatan "' . $nama . '" berhasil diperbarui.');
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_jabatan'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM jabatan WHERE id_jabatan = :id");
            $del->execute([':id' => $id]);
            set_flash('success', 'Jabatan berhasil dihapus.');
        }
        header('Location: index.php');
        exit;
    }
}

$editRow = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM jabatan WHERE id_jabatan = :id");
    $st->execute([':id' => (int)$_GET['edit']]);
    $editRow = $st->fetch();
}

$viewJabatan = null;
$anggotaJabatan = [];
if (!empty($_GET['lihat_anggota'])) {
    $idJ = (int)$_GET['lihat_anggota'];
    $stJ = $pdo->prepare("SELECT * FROM jabatan WHERE id_jabatan = :id");
    $stJ->execute([':id' => $idJ]);
    $viewJabatan = $stJ->fetch();

    if ($viewJabatan) {
        $stA = $pdo->prepare("
            SELECT a.*, d.nama_divisi
            FROM anggota a
            LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
            WHERE a.id_jabatan = :id
            ORDER BY a.nama_lengkap ASC
        ");
        $stA->execute([':id' => $idJ]);
        $anggotaJabatan = $stA->fetchAll();
    }
}

$jabatanList = $pdo->query("
    SELECT j.*, COUNT(a.id_anggota) AS total_anggota
    FROM jabatan j
    LEFT JOIN anggota a ON j.id_jabatan = a.id_jabatan
    GROUP BY j.id_jabatan
    ORDER BY j.level_urutan ASC, j.id_jabatan ASC
")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen Struktur Jabatan</h2>
        <p>Kelola hierarki kepengurusan dan keanggotaan pada UKM Olahraga.</p>
    </div>
</div>

<?php if ($viewJabatan): ?>
    <div class="card" style="border-color:#2563eb;">
        <div class="card-header">
            <h3 class="card-title">Pemegang Jabatan: <?= e($viewJabatan['nama_jabatan']) ?> (<?= count($anggotaJabatan) ?> Orang)</h3>
            <a href="index.php" class="btn btn-sm btn-outline">Tutup</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Anggota</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <th>Divisi</th>
                        <th>Angkatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaJabatan)): ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada anggota pada jabatan ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($anggotaJabatan as $i => $ag): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($ag['kode_anggota']) ?></td>
                                <td><?= e($ag['npm']) ?></td>
                                <td><strong><?= e($ag['nama_lengkap']) ?></strong></td>
                                <td><span class="badge badge-primary"><?= e($ag['nama_divisi'] ?? '-') ?></span></td>
                                <td><?= e((string)$ag['angkatan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.6fr; align-items: start;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $editRow ? 'Ubah Data Jabatan' : 'Tambah Jabatan Baru' ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id_jabatan" value="<?= (int)$editRow['id_jabatan'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_jabatan">Nama Jabatan *</label>
                    <input type="text" id="nama_jabatan" name="nama_jabatan" class="form-control" placeholder="Contoh: Koordinator Pelatih" value="<?= e($editRow['nama_jabatan'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="level_urutan">Urutan Level Hierarki (1 = Tertinggi) *</label>
                    <input type="number" id="level_urutan" name="level_urutan" class="form-control" min="1" max="50" value="<?= e((string)($editRow['level_urutan'] ?? 7)) ?>" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Tugas Pokok</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Penjelasan singkat tanggung jawab jabatan..."><?= e($editRow['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="action-btns">
                    <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Jabatan' ?></button>
                    <?php if ($editRow): ?>
                        <a href="index.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Jabatan Organisasi</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Level</th>
                        <th>Nama Jabatan &amp; Deskripsi</th>
                        <th>Jumlah Anggota</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jabatanList as $jab): ?>
                        <tr>
                            <td><span class="badge badge-secondary">#<?= (int)$jab['level_urutan'] ?></span></td>
                            <td>
                                <strong><?= e($jab['nama_jabatan']) ?></strong>
                                <div style="font-size:12px;color:#64748b;"><?= e($jab['deskripsi']) ?></div>
                            </td>
                            <td>
                                <a href="index.php?lihat_anggota=<?= (int)$jab['id_jabatan'] ?>" class="badge badge-primary">
                                    <?= (int)$jab['total_anggota'] ?> Anggota (Lihat)
                                </a>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?edit=<?= (int)$jab['id_jabatan'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Hapus jabatan <?= e(addslashes($jab['nama_jabatan'])) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_jabatan" value="<?= (int)$jab['id_jabatan'] ?>">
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

