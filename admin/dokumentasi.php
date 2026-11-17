<?php
$page_title  = 'Kelola Dokumentasi Kegiatan UKM';
$active_menu = 'dokumentasi';
require_once __DIR__ . '/../config/koneksi.php';
cek_admin();

// Simpan Dokumentasi (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_dokumentasi'])) {
    $id_dokumentasi    = (int)($_POST['id_dokumentasi'] ?? 0);
    $judul_dokumentasi = esc($conn, $_POST['judul_dokumentasi'] ?? '');
    $id_keg_raw        = (int)($_POST['id_kegiatan'] ?? 0);
    $id_keg_sql        = $id_keg_raw > 0 ? $id_keg_raw : 'NULL';
    $id_div_raw        = (int)($_POST['id_divisi'] ?? 0);
    $id_div_sql        = $id_div_raw > 0 ? $id_div_raw : 'NULL';
    $tanggal_upload    = esc($conn, $_POST['tanggal_upload'] ?? date('Y-m-d'));
    $deskripsi         = esc($conn, $_POST['deskripsi'] ?? '');
    $nama_file_lama    = esc($conn, $_POST['nama_file_lama'] ?? 'doc_turnamen.svg');
    $nama_file_final   = $nama_file_lama;

    // Cek apakah ada file foto baru yang diunggah
    if (isset($_FILES['file_foto']) && $_FILES['file_foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['file_foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];
        if (in_array($ext, $allowed)) {
            $new_name = 'dok_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $target_dir = __DIR__ . '/../uploads/dokumentasi/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            if (move_uploaded_file($_FILES['file_foto']['tmp_name'], $target_dir . $new_name)) {
                $nama_file_final = $new_name;
            }
        }
    } elseif (!empty($_POST['preset_svg'])) {
        $nama_file_final = esc($conn, $_POST['preset_svg']);
    }

    if ($id_dokumentasi > 0) {
        $sql = "UPDATE dokumentasi SET
                judul_dokumentasi='$judul_dokumentasi', id_kegiatan=$id_keg_sql, id_divisi=$id_div_sql,
                nama_file='$nama_file_final', tanggal_upload='$tanggal_upload', deskripsi='$deskripsi'
                WHERE id_dokumentasi=$id_dokumentasi";
        mysqli_query($conn, $sql);
        set_flash('success', 'Data dokumentasi kegiatan berhasil diperbarui.');
    } else {
        $sql = "INSERT INTO dokumentasi (judul_dokumentasi, id_kegiatan, id_divisi, nama_file, tanggal_upload, deskripsi)
                VALUES ('$judul_dokumentasi', $id_keg_sql, $id_div_sql, '$nama_file_final', '$tanggal_upload', '$deskripsi')";
        mysqli_query($conn, $sql);
        set_flash('success', 'Dokumentasi kegiatan baru berhasil disimpan.');
    }
    header('Location: dokumentasi.php');
    exit;
}

// Hapus Dokumentasi
if (isset($_GET['hapus'])) {
    $id_del = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM dokumentasi WHERE id_dokumentasi=$id_del");
    set_flash('success', 'Arsip dokumentasi berhasil dihapus.');
    header('Location: dokumentasi.php');
    exit;
}

require_once __DIR__ . '/header.php';

$list_divisi = [];
$res_d = mysqli_query($conn, "SELECT * FROM divisi ORDER BY nama_divisi ASC");
while ($r = mysqli_fetch_assoc($res_d)) $list_divisi[] = $r;

$list_kegiatan = [];
$res_k = mysqli_query($conn, "SELECT id_kegiatan, nama_kegiatan, tanggal FROM kegiatan ORDER BY tanggal DESC");
while ($r = mysqli_fetch_assoc($res_k)) $list_kegiatan[] = $r;

$aksi = $_GET['aksi'] ?? '';
$edit_data = null;
if ($aksi === 'edit' && isset($_GET['id'])) {
    $id_ed = (int)$_GET['id'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM dokumentasi WHERE id_dokumentasi=$id_ed"));
}

$q_dok = mysqli_query($conn, "
    SELECT dok.*, d.nama_divisi, k.nama_kegiatan
    FROM dokumentasi dok
    LEFT JOIN divisi d ON dok.id_divisi = d.id_divisi
    LEFT JOIN kegiatan k ON dok.id_kegiatan = k.id_kegiatan
    ORDER BY dok.tanggal_upload DESC, dok.id_dokumentasi DESC
");
?>

<?php if ($aksi === 'tambah' || ($aksi === 'edit' && $edit_data)): ?>
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-camera-retro" style="color:var(--primary-light);"></i>
            <?= $edit_data ? 'Edit Arsip Dokumentasi' : 'Upload Dokumentasi Kegiatan Baru' ?>
        </div>
        <a href="dokumentasi.php" class="btn btn-outline btn-sm">Batal</a>
    </div>
    <div class="panel-body">
        <form method="POST" action="dokumentasi.php" enctype="multipart/form-data">
            <input type="hidden" name="id_dokumentasi" value="<?= (int)($edit_data['id_dokumentasi'] ?? 0) ?>">
            <input type="hidden" name="nama_file_lama" value="<?= h($edit_data['nama_file'] ?? 'doc_turnamen.svg') ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Judul Dokumentasi *</label>
                    <input type="text" name="judul_dokumentasi" class="form-control" value="<?= h($edit_data['judul_dokumentasi'] ?? '') ?>" placeholder="Contoh: Dokumentasi Latihan Futsal" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Kegiatan / Upload *</label>
                    <input type="date" name="tanggal_upload" class="form-control" value="<?= h($edit_data['tanggal_upload'] ?? date('Y-m-d')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Terkait Kegiatan (Opsional)</label>
                    <select name="id_kegiatan" class="form-control">
                        <option value="0">-- Pilih Kegiatan Terkait --</option>
                        <?php foreach ($list_kegiatan as $k): ?>
                            <option value="<?= $k['id_kegiatan'] ?>" <?= (($edit_data['id_kegiatan'] ?? 0) == $k['id_kegiatan']) ? 'selected' : '' ?>>
                                <?= tgl_indo($k['tanggal']) ?> - <?= h($k['nama_kegiatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Divisi Cabang Olahraga (Opsional)</label>
                    <select name="id_divisi" class="form-control">
                        <option value="0">-- Umum / Semua Divisi --</option>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= $d['id_divisi'] ?>" <?= (($edit_data['id_divisi'] ?? 0) == $d['id_divisi']) ? 'selected' : '' ?>>
                                <?= h($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Upload File Foto (JPG/PNG/WEBP/SVG)</label>
                    <input type="file" name="file_foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg,.gif">
                    <small style="color:var(--text-muted);">Kosongkan bila menggunakan gambar ilustrasi preset di sebelah kanan.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Atau Gunakan Ilustrasi Banner Olahraga</label>
                    <select name="preset_svg" class="form-control">
                        <option value="">-- Gunakan File Upload / Tetap --</option>
                        <option value="doc_futsal.svg">Banner Futsal &amp; Sepak Bola</option>
                        <option value="doc_basket.svg">Banner Bola Basket</option>
                        <option value="doc_badminton.svg">Banner Bulu Tangkis</option>
                        <option value="doc_turnamen.svg">Banner Turnamen POM-Polinela</option>
                        <option value="doc_muker.svg">Banner Musyawarah Kerja Pengurus</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label">Deskripsi Dokumentasi *</label>
                    <textarea name="deskripsi" class="form-control" rows="2" placeholder="Penjelasan dokumentasi kegiatan..." required><?= h($edit_data['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <button type="submit" name="simpan_dokumentasi" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Dokumentasi
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-images" style="color:var(--primary-light);"></i> Galeri &amp; Arsip Dokumentasi Kegiatan UKM
        </div>
        <a href="dokumentasi.php?aksi=tambah" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-cloud-arrow-up"></i> Upload Dokumentasi
        </a>
    </div>

    <div class="panel-body">
        <div class="cards-grid-3">
            <?php while ($dk = mysqli_fetch_assoc($q_dok)):
                $img_url = '../uploads/dokumentasi/' . $dk['nama_file'];
                if (!file_exists(__DIR__ . '/../uploads/dokumentasi/' . $dk['nama_file'])) {
                    $img_url = '../uploads/dokumentasi/doc_turnamen.svg';
                }
            ?>
            <div class="doc-card">
                <img src="<?= h($img_url) ?>" alt="<?= h($dk['judul_dokumentasi']) ?>" class="doc-thumb">
                <div class="doc-body">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <span class="badge badge-info"><?= h($dk['nama_divisi'] ?: 'Kegiatan Umum UKM') ?></span>
                        <small style="color:var(--text-muted);"><?= tgl_indo($dk['tanggal_upload']) ?></small>
                    </div>
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:6px;"><?= h($dk['judul_dokumentasi']) ?></h3>
                    <?php if ($dk['nama_kegiatan']): ?>
                        <p style="font-size:12px;color:var(--primary-light);font-weight:600;margin-bottom:6px;">
                            <i class="fa-solid fa-link"></i> <?= h($dk['nama_kegiatan']) ?>
                        </p>
                    <?php endif; ?>
                    <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;"><?= h($dk['deskripsi']) ?></p>

                    <div style="display:flex;gap:8px;border-top:1px solid var(--border-color);padding-top:12px;">
                        <a href="dokumentasi.php?aksi=edit&id=<?= $dk['id_dokumentasi'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
                            <i class="fa-solid fa-pen"></i> Edit
                        </a>
                        <a href="dokumentasi.php?hapus=<?= $dk['id_dokumentasi'] ?>" onclick="return confirm('Hapus dokumentasi ini?')" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

