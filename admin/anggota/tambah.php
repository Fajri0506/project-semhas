<?php
/**
 * Tambah Data Anggota Baru (Dilengkapi Opsi Buat Akun Login Anggota Sekaligus)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Tambah Anggota Baru';
$activeMenu = 'anggota';

$divisiList  = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$jabatanList = $pdo->query("SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY level_urutan ASC")->fetchAll();

// Generate Kode Anggota Otomatis
$nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id_anggota), 0) + 1 FROM anggota")->fetchColumn();
$defaultKode = 'AGT-' . date('Y') . '-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $kode_anggota = trim($_POST['kode_anggota'] ?? $defaultKode);
    $no_surat     = trim($_POST['no_surat'] ?? '');
    $npm          = trim($_POST['npm'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $jenis_kelamin = in_array($_POST['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $_POST['jenis_kelamin'] : null;
    $sebutan      = trim($_POST['sebutan'] ?? '');
    if ($sebutan === '' && $jenis_kelamin !== null) {
        $sebutan = $jenis_kelamin === 'L' ? 'Saudara' : 'Saudari';
    }
    $email        = trim($_POST['email'] ?? '');
    $no_hp        = trim($_POST['no_hp'] ?? '') ?: '-';
    $id_divisi    = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
    $id_jabatan   = !empty($_POST['id_jabatan']) ? (int)$_POST['id_jabatan'] : null;
    $spt          = ($_POST['spt'] ?? '') !== '' ? (int)$_POST['spt'] : null;
    $angkatan     = (int)($_POST['angkatan'] ?? date('Y'));
    $alamat       = trim($_POST['alamat'] ?? '');
    $status       = $_POST['status_keanggotaan'] ?? 'Aktif';
    $buat_akun    = isset($_POST['buat_akun']);
    $username_akun = trim($_POST['username_akun'] ?? '');
    $password_akun = $_POST['password_akun'] ?? 'anggota123';

    if ($npm === '' || $nama_lengkap === '' || $email === '') {
        $errors[] = 'Nama lengkap, NPM, dan Email wajib diisi.';
    }

    // Cek duplikasi NPM / Email / Kode Anggota
    $cek = $pdo->prepare("SELECT COUNT(*) FROM anggota WHERE npm = :npm OR email = :email OR kode_anggota = :kode");
    $cek->execute([':npm' => $npm, ':email' => $email, ':kode' => $kode_anggota]);
    if ((int)$cek->fetchColumn() > 0) {
        $errors[] = 'NPM, Email, atau Kode Anggota sudah terdaftar pada sistem.';
    }

    $fotoFilename = null;
    if (!empty($_FILES['foto_profil']['name'])) {
        $upload = upload_file($_FILES['foto_profil'], 'anggota', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 2);
        if (!$upload['status']) {
            $errors[] = $upload['message'];
        } else {
            $fotoFilename = $upload['filename'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO anggota (kode_anggota, no_surat, npm, nama_lengkap, jenis_kelamin, sebutan, email, no_hp, id_divisi, id_jabatan, spt, angkatan, alamat, foto_profil, status_keanggotaan)
            VALUES (:kode, :no_surat, :npm, :nama, :jk, :sebutan, :email, :hp, :divisi, :jabatan, :spt, :angkatan, :alamat, :foto, :status)
        ");
        $stmt->execute([
            ':kode'     => $kode_anggota,
            ':no_surat' => $no_surat !== '' ? $no_surat : null,
            ':npm'      => $npm,
            ':nama'     => $nama_lengkap,
            ':jk'       => $jenis_kelamin,
            ':sebutan'  => $sebutan !== '' ? $sebutan : null,
            ':email'    => $email,
            ':hp'       => $no_hp,
            ':divisi'   => $id_divisi,
            ':jabatan'  => $id_jabatan,
            ':spt'      => $spt,
            ':angkatan' => $angkatan,
            ':alamat'   => $alamat,
            ':foto'     => $fotoFilename,
            ':status'   => $status
        ]);

        $newIdAnggota = (int)$pdo->lastInsertId();

        // Jika dicentang buat akun login anggota
        if ($buat_akun) {
            $uname = $username_akun !== '' ? $username_akun : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $nama_lengkap)[0])) . substr($npm, -3);

            // Default password anggota menggunakan nama divisi jika dikosongkan atau default
            if (empty($password_akun) || $password_akun === 'anggota123') {
                if ($id_divisi) {
                    $divStmt = $pdo->prepare("SELECT nama_divisi FROM divisi WHERE id_divisi = :id");
                    $divStmt->execute([':id' => $id_divisi]);
                    $divName = strtolower($divStmt->fetchColumn() ?: '');
                    if (strpos($divName, 'futsal') !== false) {
                        $password_akun = 'futsal';
                    } elseif (strpos($divName, 'basket') !== false) {
                        $password_akun = 'basket';
                    } elseif (strpos($divName, 'badminton') !== false || strpos($divName, 'bulu tangkis') !== false) {
                        $password_akun = 'badminton';
                    } elseif (strpos($divName, 'voli') !== false) {
                        $password_akun = 'voli';
                    } elseif (strpos($divName, 'silat') !== false) {
                        $password_akun = 'silat';
                    } elseif (strpos($divName, 'catur') !== false) {
                        $password_akun = 'catur';
                    } elseif (strpos($divName, 'tenis meja') !== false) {
                        $password_akun = 'tenismeja';
                    } else {
                        $password_akun = strtolower(trim(str_replace('divisi', '', $divName))) ?: 'anggota';
                    }
                } else {
                    $password_akun = 'anggota';
                }
            }

            $pwHash = password_hash($password_akun, PASSWORD_BCRYPT);

            $cekUser = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
            $cekUser->execute([':u' => $uname, ':e' => $email]);
            if ((int)$cekUser->fetchColumn() === 0) {
                $insUser = $pdo->prepare("
                    INSERT INTO users (username, email, password, nama_lengkap, role, id_anggota, status_akun)
                    VALUES (:u, :e, :p, :nama, 'anggota', :id_agt, 'Aktif')
                ");
                $insUser->execute([
                    ':u'      => $uname,
                    ':e'      => $email,
                    ':p'      => $pwHash,
                    ':nama'   => $nama_lengkap,
                    ':id_agt' => $newIdAnggota
                ]);
            }
        }

        set_flash('success', 'Data anggota "' . $nama_lengkap . '" berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Tambah Anggota Baru</h2>
        <p>Lengkapi formulir di bawah ini untuk mendaftarkan anggota baru UKM Olahraga.</p>
    </div>
    <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Anggota</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <div>
            <?php foreach ($errors as $err): ?>
                <div>&bull; <?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_anggota">ID / Kode Anggota *</label>
                    <input type="text" id="kode_anggota" name="kode_anggota" class="form-control" value="<?= e($_POST['kode_anggota'] ?? $defaultKode) ?>" required>
                </div>

                <div class="form-group">
                    <label for="npm">NPM (Nomor Pokok Mahasiswa) *</label>
                    <input type="text" id="npm" name="npm" class="form-control" placeholder="Contoh: 2310511088" value="<?= e($_POST['npm'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" placeholder="Nama lengkap sesuai KTM" value="<?= e($_POST['nama_lengkap'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email *</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@kampus.ac.id" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp (Opsional)</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" placeholder="Contoh: 081234567890" value="<?= e($_POST['no_hp'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" onchange="document.getElementById('sebutan').value = this.value === 'P' ? 'Saudari' : (this.value === 'L' ? 'Saudara' : '')">
                        <option value="">-- Pilih --</option>
                        <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>L (Laki-laki)</option>
                        <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>P (Perempuan)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sebutan">Sebutan</label>
                    <input type="text" id="sebutan" name="sebutan" class="form-control" placeholder="Saudara / Saudari" value="<?= e($_POST['sebutan'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="spt">Tingkat SPT</label>
                    <select id="spt" name="spt" class="form-control">
                        <option value="">-- Belum SPT --</option>
                        <option value="1" <?= ($_POST['spt'] ?? '') === '1' ? 'selected' : '' ?>>SPT 1</option>
                        <option value="2" <?= ($_POST['spt'] ?? '') === '2' ? 'selected' : '' ?>>SPT 2</option>
                        <option value="3" <?= ($_POST['spt'] ?? '') === '3' ? 'selected' : '' ?>>SPT 3</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_surat">No. Surat SPT (Opsional)</label>
                    <input type="text" id="no_surat" name="no_surat" class="form-control" placeholder="Contoh: 390/Olahraga/A/2026" value="<?= e($_POST['no_surat'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="angkatan">Tahun Angkatan *</label>
                    <input type="number" id="angkatan" name="angkatan" class="form-control" min="2018" max="2030" value="<?= e($_POST['angkatan'] ?? date('Y')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga *</label>
                    <select id="id_divisi" name="id_divisi" class="form-control" required>
                        <option value="">-- Pilih Divisi --</option>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= ((int)($_POST['id_divisi'] ?? 0) === (int)$div['id_divisi']) ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_jabatan">Jabatan di UKM *</label>
                    <select id="id_jabatan" name="id_jabatan" class="form-control" required>
                        <?php foreach ($jabatanList as $jab): ?>
                            <option value="<?= (int)$jab['id_jabatan'] ?>" <?= ((int)($_POST['id_jabatan'] ?? 7) === (int)$jab['id_jabatan']) ? 'selected' : '' ?>>
                                <?= e($jab['nama_jabatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status_keanggotaan">Status Keanggotaan *</label>
                    <select id="status_keanggotaan" name="status_keanggotaan" class="form-control" required>
                        <option value="Aktif">Aktif</option>
                        <option value="Non-Aktif">Non-Aktif</option>
                        <option value="Alumni">Alumni</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto_profil">Foto Profil (Opsional, Maks 2MB)</label>
                    <input type="file" id="foto_profil" name="foto_profil" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg" data-preview="previewFoto">
                    <img id="previewFoto" src="" alt="Preview" style="display:none;margin-top:10px;width:80px;height:80px;border-radius:50%;object-fit:cover;">
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat Domisili</label>
                    <textarea id="alamat" name="alamat" class="form-control" placeholder="Masukkan alamat lengkap tempat tinggal anggota"><?= e($_POST['alamat'] ?? '') ?></textarea>
                </div>

                <!-- Opsi Buat Akun Login Sekaligus -->
                <div class="form-group full-width" style="background:rgba(15,23,42,0.65);padding:16px;border-radius:10px;border:1px solid rgba(255,255,255,0.1);">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px;color:#f8fafc;">
                        <input type="checkbox" name="buat_akun" value="1" checked>
                        <strong>Buatkan juga Akun Login untuk Anggota ini secara otomatis</strong>
                    </label>
                    <div class="form-grid" style="margin-top:10px;">
                        <div>
                            <label for="username_akun">Username Login (Kosongkan untuk otomatis dari Nama+NPM)</label>
                            <input type="text" id="username_akun" name="username_akun" class="form-control" placeholder="Otomatis jika dikosongkan">
                        </div>
                        <div>
                            <label for="password_akun">Password Awal (Kosongkan/biarkan default nama divisi)</label>
                            <input type="text" id="password_akun" name="password_akun" class="form-control" placeholder="Default sesuai nama divisi (contoh: futsal, basket)">
                        </div>
                    </div>
                </div>
            </div>

            <div class="action-btns" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Data Anggota</button>
                <a href="index.php" class="btn btn-outline btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

