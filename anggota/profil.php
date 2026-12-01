<?php
/**
 * Halaman Profil Anggota UKM Olahraga
 * Anggota dapat melihat informasi profil lengkapnya dan memperbarui nomor HP, alamat, atau password.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Profil Saya';
$activeMenu = 'profil';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idUser    = (int)($_SESSION['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $pw_baru = $_POST['password_baru'] ?? '';

    if ($idAnggota > 0 && $no_hp !== '') {
        $upd = $pdo->prepare("UPDATE anggota SET no_hp = :hp, alamat = :al WHERE id_anggota = :id");
        $upd->execute([':hp' => $no_hp, ':al' => $alamat, ':id' => $idAnggota]);
    }

    if ($pw_baru !== '') {
        $hash = password_hash($pw_baru, PASSWORD_BCRYPT);
        $updPw = $pdo->prepare("UPDATE users SET password = :p WHERE id_user = :id");
        $updPw->execute([':p' => $hash, ':id' => $idUser]);
    }

    set_flash('success', 'Data profil Anda berhasil diperbarui.');
    header('Location: profil.php');
    exit;
}

$profil = null;
if ($idAnggota > 0) {
    $stmt = $pdo->prepare("
        SELECT a.*, d.kode_divisi, d.nama_divisi, d.jadwal_rutin, j.nama_jabatan
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.id_anggota = :id
    ");
    $stmt->execute([':id' => $idAnggota]);
    $profil = $stmt->fetch();
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Profil Anggota UKM Olahraga</h2>
        <p>Informasi kartu identitas keanggotaan, divisi cabang olahraga, dan pembaruan kontak.</p>
    </div>
</div>

<?php if (!$profil): ?>
    <div class="alert alert-warning">Akun Anda belum ditautkan dengan data induk anggota. Silakan hubungi Admin/Pengurus UKM.</div>
<?php else: ?>
    <div class="grid-2" style="grid-template-columns: 1fr 1.4fr; align-items: start;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Kartu Identitas Anggota</h3>
            </div>
            <div class="card-body" style="text-align:center;">
                <div style="width:92px;height:92px;border-radius:50%;background:linear-gradient(135deg,#0f172a,#2563eb);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:34px;font-weight:700;margin-bottom:14px;">
                    <?= e(strtoupper(substr($profil['nama_lengkap'], 0, 1))) ?>
                </div>
                <h3 style="margin-bottom:4px;"><?= e($profil['nama_lengkap']) ?></h3>
                <div style="color:#2563eb;font-weight:600;margin-bottom:16px;"><?= e($profil['kode_anggota']) ?></div>

                <table class="table" style="text-align:left;">
                    <tbody>
                        <tr>
                            <th>NPM</th>
                            <td><strong><?= e($profil['npm']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Divisi Cabor</th>
                            <td><span class="badge badge-primary"><?= e($profil['nama_divisi'] ?? '-') ?></span></td>
                        </tr>
                        <tr>
                            <th>Jabatan</th>
                            <td><?= e($profil['nama_jabatan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Tingkat SPT</th>
                            <td>
                                <?php if (!empty($profil['spt'])): ?>
                                    <?php
                                    $sptBadge = (int)$profil['spt'] === 3 ? 'badge-success' : ((int)$profil['spt'] === 2 ? 'badge-primary' : 'badge-warning');
                                    ?>
                                    <span class="badge <?= $sptBadge ?>">SPT <?= (int)$profil['spt'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Belum SPT</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($profil['no_surat'])): ?>
                        <tr>
                            <th>No. Surat SPT</th>
                            <td><strong><?= e($profil['no_surat']) ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($profil['jenis_kelamin']) || !empty($profil['sebutan'])): ?>
                        <tr>
                            <th>JK / Sebutan</th>
                            <td><?= e($profil['jenis_kelamin'] ?? '-') ?> <?= !empty($profil['sebutan']) ? '(' . e($profil['sebutan']) . ')' : '' ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Angkatan</th>
                            <td><?= e((string)$profil['angkatan']) ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><span class="badge badge-success"><?= e($profil['status_keanggotaan']) ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Perbarui Kontak &amp; Keamanan Akun</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="profil.php">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>Nama Lengkap (Sesuai Data Induk)</label>
                        <input type="text" class="form-control" value="<?= e($profil['nama_lengkap']) ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" class="form-control" value="<?= e($profil['email']) ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="no_hp">Nomor HP / WhatsApp Aktif *</label>
                        <input type="text" id="no_hp" name="no_hp" class="form-control" value="<?= e($profil['no_hp']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Domisili</label>
                        <textarea id="alamat" name="alamat" class="form-control"><?= e($profil['alamat']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="password_baru">Ganti Password Login (Kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" id="password_baru" name="password_baru" class="form-control" placeholder="Masukkan password baru...">
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

