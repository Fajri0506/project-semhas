<?php
/**
 * Manajemen Kegiatan UKM Olahraga (Latihan Rutin, Program Kerja, Kegiatan Lainnya)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Kegiatan';
$activeMenu = 'kegiatan';

// Proses Hapus Kegiatan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $idHapus = (int)($_POST['id_kegiatan'] ?? 0);
    if ($idHapus > 0) {
        $del = $pdo->prepare("DELETE FROM kegiatan WHERE id_kegiatan = :id");
        $del->execute([':id' => $idHapus]);
        set_flash('success', 'Data kegiatan berhasil dihapus.');
    }
    header('Location: index.php');
    exit;
}

$jenisFilter  = trim($_GET['jenis'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$keyword      = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(k.nama_kegiatan LIKE :kw1 OR k.kode_kegiatan LIKE :kw2 OR k.lokasi LIKE :kw3)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
}
if ($jenisFilter !== '') {
    $where[] = "k.jenis_kegiatan = :jenis";
    $params[':jenis'] = $jenisFilter;
}
if ($statusFilter !== '') {
    $where[] = "k.status_kegiatan = :status";
    $params[':status'] = $statusFilter;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT k.*, d.nama_divisi,
           (SELECT COUNT(*) FROM absensi ab WHERE ab.id_kegiatan = k.id_kegiatan AND ab.status_kehadiran = 'Hadir') AS jml_hadir
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    {$whereSql}
    ORDER BY k.tanggal DESC, k.waktu_mulai DESC
");
$stmt->execute($params);
$kegiatanList = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Daftar Kegiatan UKM Olahraga</h2>
        <p>Kelola jadwal latihan rutin, pelaksanaan program kerja organisasi, dan kegiatan eksternal lainnya.</p>
    </div>
    <div class="action-btns">
        <a href="tambah.php" class="btn btn-primary">+ Tambah Kegiatan</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="" class="filter-bar">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Nama / Kode / Lokasi Kegiatan</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik nama kegiatan..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="jenis">Jenis Kegiatan</label>
                <select id="jenis" name="jenis" class="form-control">
                    <option value="">-- Semua Jenis --</option>
                    <option value="Latihan Rutin" <?= $jenisFilter === 'Latihan Rutin' ? 'selected' : '' ?>>Latihan Rutin</option>
                    <option value="Program Kerja" <?= $jenisFilter === 'Program Kerja' ? 'selected' : '' ?>>Program Kerja</option>
                    <option value="Kegiatan Lainnya" <?= $jenisFilter === 'Kegiatan Lainnya' ? 'selected' : '' ?>>Kegiatan Lainnya</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status Kegiatan</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua Status --</option>
                    <option value="Direncanakan" <?= $statusFilter === 'Direncanakan' ? 'selected' : '' ?>>Direncanakan</option>
                    <option value="Berlangsung" <?= $statusFilter === 'Berlangsung' ? 'selected' : '' ?>>Berlangsung</option>
                    <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                    <option value="Dibatalkan" <?= $statusFilter === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
            </div>

            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Filter</button>
                <a href="index.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kegiatan &amp; Divisi</th>
                        <th>Jenis</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kegiatanList)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:24px;">Data kegiatan tidak ditemukan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kegiatanList as $keg): ?>
                            <tr>
                                <td><strong><?= e($keg['kode_kegiatan']) ?></strong></td>
                                <td>
                                    <strong><?= e($keg['nama_kegiatan']) ?></strong>
                                    <div style="font-size:12px;color:#2563eb;"><?= e($keg['nama_divisi'] ?? 'Seluruh Divisi UKM') ?></div>
                                </td>
                                <td>
                                    <?php
                                    $jClass = $keg['jenis_kegiatan'] === 'Latihan Rutin' ? 'badge-info' : ($keg['jenis_kegiatan'] === 'Program Kerja' ? 'badge-primary' : 'badge-secondary');
                                    ?>
                                    <span class="badge <?= $jClass ?>"><?= e($keg['jenis_kegiatan']) ?></span>
                                </td>
                                <td>
                                    <div><?= format_tanggal($keg['tanggal']) ?></div>
                                    <div style="font-size:12px;color:#64748b;"><?= substr($keg['waktu_mulai'], 0, 5) ?> - <?= substr($keg['waktu_selesai'], 0, 5) ?> WIB</div>
                                </td>
                                <td><?= e($keg['lokasi']) ?></td>
                                <td>
                                    <?php
                                    $sClass = 'badge-secondary';
                                    if ($keg['status_kegiatan'] === 'Selesai') $sClass = 'badge-success';
                                    elseif ($keg['status_kegiatan'] === 'Berlangsung') $sClass = 'badge-primary';
                                    elseif ($keg['status_kegiatan'] === 'Direncanakan') $sClass = 'badge-warning';
                                    elseif ($keg['status_kegiatan'] === 'Dibatalkan') $sClass = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $sClass ?>"><?= e($keg['status_kegiatan']) ?></span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="detail.php?id=<?= (int)$keg['id_kegiatan'] ?>" class="btn btn-sm btn-outline">Detail</a>
                                        <a href="edit.php?id=<?= (int)$keg['id_kegiatan'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus kegiatan <?= e(addslashes($keg['nama_kegiatan'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_kegiatan" value="<?= (int)$keg['id_kegiatan'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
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

