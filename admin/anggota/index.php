<?php
/**
 * Manajemen Anggota - Daftar, Pencarian, Filter Divisi & Angkatan, serta Hapus Anggota
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Data Anggota';
$activeMenu = 'anggota';

// Proses Hapus Anggota (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $idHapus = (int)($_POST['id_anggota'] ?? 0);

    if ($idHapus > 0) {
        $stmtCek = $pdo->prepare("SELECT foto_profil, nama_lengkap FROM anggota WHERE id_anggota = :id");
        $stmtCek->execute([':id' => $idHapus]);
        $row = $stmtCek->fetch();

        if ($row) {
            if (!empty($row['foto_profil'])) {
                $filePath = ROOT_PATH . '/uploads/anggota/' . $row['foto_profil'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
            $del = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = :id");
            $del->execute([':id' => $idHapus]);
            set_flash('success', 'Data anggota "' . $row['nama_lengkap'] . '" berhasil dihapus.');
        }
    }
    header('Location: index.php');
    exit;
}

// Parameter Pencarian & Filter
$keyword   = trim($_GET['q'] ?? '');
$idDivisi  = (int)($_GET['divisi'] ?? 0);
$angkatan  = trim($_GET['angkatan'] ?? '');
$status    = trim($_GET['status'] ?? '');

// Ambil daftar divisi dan angkatan untuk dropdown filter
$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$angkatanOptions = $pdo->query("SELECT DISTINCT angkatan FROM anggota ORDER BY angkatan DESC")->fetchAll(PDO::FETCH_COLUMN);

// Query dinamis dengan Prepared Statement
$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(a.nama_lengkap LIKE :kw1 OR a.npm LIKE :kw2 OR a.kode_anggota LIKE :kw3 OR a.email LIKE :kw4)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
    $params[':kw4'] = "%{$keyword}%";
}
if ($idDivisi > 0) {
    $where[] = "a.id_divisi = :divisi";
    $params[':divisi'] = $idDivisi;
}
if ($angkatan !== '') {
    $where[] = "a.angkatan = :angkatan";
    $params[':angkatan'] = $angkatan;
}
if ($status !== '') {
    $where[] = "a.status_keanggotaan = :status";
    $params[':status'] = $status;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT a.*, d.nama_divisi, j.nama_jabatan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    {$whereSql}
    ORDER BY a.id_anggota DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$anggotaList = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Daftar Anggota UKM Olahraga</h2>
        <p>Kelola data induk anggota, keanggotaan divisi cabang olahraga, jabatan, dan status aktif.</p>
    </div>
    <div class="action-btns">
        <a href="tambah.php" class="btn btn-primary">+ Tambah Anggota Baru</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <!-- Filter & Pencarian -->
        <form method="GET" action="" class="filter-bar">
            <div class="filter-group" style="flex:2;">
                <label for="q">Pencarian (Nama / NPM / ID Anggota / Email)</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik kata kunci pencarian..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="divisi">Filter Divisi</label>
                <select id="divisi" name="divisi" class="form-control">
                    <option value="0">-- Semua Divisi --</option>
                    <?php foreach ($divisiOptions as $div): ?>
                        <option value="<?= (int)$div['id_divisi'] ?>" <?= $idDivisi === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                            <?= e($div['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="angkatan">Filter Angkatan</label>
                <select id="angkatan" name="angkatan" class="form-control">
                    <option value="">-- Semua Angkatan --</option>
                    <?php foreach ($angkatanOptions as $thn): ?>
                        <option value="<?= e((string)$thn) ?>" <?= $angkatan === (string)$thn ? 'selected' : '' ?>>
                            Angkatan <?= e((string)$thn) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua Status --</option>
                    <option value="Aktif" <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="Non-Aktif" <?= $status === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                    <option value="Alumni" <?= $status === 'Alumni' ? 'selected' : '' ?>>Alumni</option>
                </select>
            </div>

            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Terapkan</button>
                <a href="index.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Profil &amp; Nama</th>
                        <th>NPM &amp; ID</th>
                        <th>Divisi &amp; Jabatan</th>
                        <th>Angkatan</th>
                        <th>Kontak</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaList)): ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 28px;">Data anggota tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($anggotaList as $idx => $agt): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <?php if (!empty($agt['foto_profil']) && file_exists(ROOT_PATH . '/uploads/anggota/' . $agt['foto_profil'])): ?>
                                            <img src="<?= BASE_URL ?>/uploads/anggota/<?= e($agt['foto_profil']) ?>" alt="Foto" class="avatar-thumb">
                                        <?php else: ?>
                                            <div class="avatar-thumb"><?= e(strtoupper(substr($agt['nama_lengkap'], 0, 1))) ?></div>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= e($agt['nama_lengkap']) ?></strong>
                                            <div style="font-size:12px;color:#64748b;"><?= e($agt['alamat'] ?: '-') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= e($agt['npm']) ?></strong>
                                    <div style="font-size:11.5px;color:#2563eb;font-weight:600;"><?= e($agt['kode_anggota']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= e($agt['nama_divisi'] ?? 'Belum Ditentukan') ?></span>
                                    <div style="font-size:12px;color:#475569;margin-top:4px;"><?= e($agt['nama_jabatan'] ?? '-') ?></div>
                                </td>
                                <td><?= e((string)$agt['angkatan']) ?></td>
                                <td>
                                    <div><?= e($agt['email']) ?></div>
                                    <div style="font-size:12px;color:#64748b;"><?= e($agt['no_hp']) ?></div>
                                </td>
                                <td>
                                    <?php
                                    $stClass = $agt['status_keanggotaan'] === 'Aktif' ? 'badge-success' : ($agt['status_keanggotaan'] === 'Alumni' ? 'badge-info' : 'badge-danger');
                                    ?>
                                    <span class="badge <?= $stClass ?>"><?= e($agt['status_keanggotaan']) ?></span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="edit.php?id=<?= (int)$agt['id_anggota'] ?>" class="btn btn-sm btn-outline" title="Edit Anggota">Edit</a>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus anggota <?= e(addslashes($agt['nama_lengkap'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_anggota" value="<?= (int)$agt['id_anggota'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

