<?php
/**
 * Edit Program Kerja Kepengurusan Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Edit Program Kerja';
$activeMenu = 'progja';

$idProgja = (int)($_GET['id'] ?? 0);
if ($idProgja <= 0) {
    header('Location: index.php');
    exit;
}

$stmtP = $pdo->prepare("SELECT * FROM program_kerja WHERE id_progja = :id");
$stmtP->execute([':id' => $idProgja]);
$progja = $stmtP->fetch();

if (!$progja) {
    set_flash('danger', 'Data program kerja tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$namaProgja      = $progja['nama_progja'];
$kodeProgja      = $progja['kode_progja'];
$deskripsi       = $progja['deskripsi'] ?? '';
$penanggungJawab = $progja['penanggung_jawab'];
$idDivisi        = (int)($progja['id_divisi'] ?? 0);
$tanggalMulai    = $progja['tanggal_mulai'];
$tanggalSelesai  = $progja['tanggal_selesai'];
$lokasi          = $progja['lokasi'];
$targetKegiatan  = $progja['target_kegiatan'] ?? '';
$keterangan      = $progja['keterangan'] ?? '';
$statusProgja    = $progja['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $namaProgja      = trim($_POST['nama_progja'] ?? '');
    $kodeProgja      = strtoupper(trim($_POST['kode_progja'] ?? ''));
    $deskripsi       = trim($_POST['deskripsi'] ?? '');
    $penanggungJawab = trim($_POST['penanggung_jawab'] ?? '');
    $idDivisi        = (int)($_POST['id_divisi'] ?? 0);
    $tanggalMulai    = trim($_POST['tanggal_mulai'] ?? '');
    $tanggalSelesai  = trim($_POST['tanggal_selesai'] ?? '');
    $lokasi          = trim($_POST['lokasi'] ?? '');
    $targetKegiatan  = trim($_POST['target_kegiatan'] ?? '');
    $keterangan      = trim($_POST['keterangan'] ?? '');
    $statusProgja    = trim($_POST['status'] ?? 'Belum Terlaksana');

    if ($namaProgja === '') {
        $errors[] = 'Nama program kerja wajib diisi.';
    }
    if ($kodeProgja === '') {
        $errors[] = 'Kode program kerja wajib diisi.';
    }
    if ($penanggungJawab === '') {
        $errors[] = 'Penanggung jawab kegiatan wajib diisi.';
    }
    if ($tanggalMulai === '' || $tanggalSelesai === '') {
        $errors[] = 'Tanggal mulai dan selesai wajib ditentukan.';
    } elseif ($tanggalSelesai < $tanggalMulai) {
        $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
    }
    if ($lokasi === '') {
        $errors[] = 'Lokasi kegiatan wajib diisi.';
    }

    // Cek duplikasi kode_progja selain ID ini
    $cekKode = $pdo->prepare("SELECT COUNT(*) FROM program_kerja WHERE kode_progja = :kd AND id_progja != :id");
    $cekKode->execute([':kd' => $kodeProgja, ':id' => $idProgja]);
    if ($cekKode->fetchColumn() > 0) {
        $errors[] = "Kode program kerja '{$kodeProgja}' sudah digunakan oleh kegiatan lain.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $statusKegiatanMap = [
                'Belum Terlaksana'  => 'Direncanakan',
                'Sedang Terlaksana' => 'Berlangsung',
                'Terlaksana'        => 'Selesai'
            ];
            $stKeg = $statusKegiatanMap[$statusProgja] ?? 'Direncanakan';

            // Update atau buat kegiatan pendamping
            $idKegiatan = (int)($progja['id_kegiatan'] ?? 0);
            if ($idKegiatan > 0) {
                $stmtKeg = $pdo->prepare("
                    UPDATE kegiatan
                    SET nama_kegiatan = :nama,
                        id_divisi     = :div,
                        tanggal       = :tgl,
                        lokasi        = :lok,
                        deskripsi     = :desk,
                        status_kegiatan = :st
                    WHERE id_kegiatan = :id
                ");
                $stmtKeg->execute([
                    ':nama' => $namaProgja,
                    ':div'  => $idDivisi > 0 ? $idDivisi : null,
                    ':tgl'  => $tanggalMulai,
                    ':lok'  => $lokasi,
                    ':desk' => $deskripsi,
                    ':st'   => $stKeg,
                    ':id'   => $idKegiatan
                ]);
            } else {
                // Buat jika belum terhubung
                $stmtKeg = $pdo->prepare("
                    INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
                    VALUES (:kode, :nama, 'Program Kerja', :div, :tgl, '08:00:00', '17:00:00', :lok, :desk, :st)
                ");
                $stmtKeg->execute([
                    ':kode' => 'KEG-' . $kodeProgja,
                    ':nama' => $namaProgja,
                    ':div'  => $idDivisi > 0 ? $idDivisi : null,
                    ':tgl'  => $tanggalMulai,
                    ':lok'  => $lokasi,
                    ':desk' => $deskripsi,
                    ':st'   => $stKeg
                ]);
                $idKegiatan = (int)$pdo->lastInsertId();
            }

            // Update Program Kerja
            $stmtUp = $pdo->prepare("
                UPDATE program_kerja
                SET kode_progja      = :kode,
                    nama_progja      = :nama,
                    deskripsi        = :desk,
                    penanggung_jawab = :pj,
                    id_divisi        = :div,
                    tanggal_mulai    = :tm,
                    tanggal_selesai  = :ts,
                    lokasi           = :lok,
                    target_kegiatan  = :tgt,
                    keterangan       = :ket,
                    status           = :st,
                    id_kegiatan      = :id_keg
                WHERE id_progja = :id
            ");
            $stmtUp->execute([
                ':kode'   => $kodeProgja,
                ':nama'   => $namaProgja,
                ':desk'   => $deskripsi,
                ':pj'     => $penanggungJawab,
                ':div'    => $idDivisi > 0 ? $idDivisi : null,
                ':tm'     => $tanggalMulai,
                ':ts'     => $tanggalSelesai,
                ':lok'    => $lokasi,
                ':tgt'    => $targetKegiatan,
                ':ket'    => $keterangan,
                ':st'     => $statusProgja,
                ':id_keg' => $idKegiatan,
                ':id'     => $idProgja
            ]);

            $pdo->commit();
            set_flash('success', "Program kerja '{$namaProgja}' berhasil diperbarui.");
            header('Location: detail.php?id=' . $idProgja);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memperbarui program kerja: ' . $e->getMessage();
        }
    }
}

$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Edit Program Kerja</h2>
        <p>Perbarui informasi rencana atau pelaksanaan program kerja kepengurusan Angkatan 2024.</p>
    </div>
    <div class="action-btns">
        <a href="detail.php?id=<?= $idProgja ?>" class="btn btn-outline">&larr; Kembali ke Detail</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <ul style="margin:0;padding-left:20px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Edit Program Kerja: <?= e($progja['nama_progja']) ?></h3>
    </div>
    <div class="card-body">
        <form method="POST" action="edit.php?id=<?= $idProgja ?>">
            <?= csrf_field() ?>

            <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:18px;">
                <div class="form-group">
                    <label for="kode_progja">Kode Program Kerja <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="kode_progja" name="kode_progja" class="form-control" value="<?= e($kodeProgja) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_progja">Nama Program Kerja <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="nama_progja" name="nama_progja" class="form-control" value="<?= e($namaProgja) ?>" required>
                </div>

                <div class="form-group">
                    <label for="penanggung_jawab">Penanggung Jawab (PJ) <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="penanggung_jawab" name="penanggung_jawab" class="form-control" value="<?= e($penanggungJawab) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="0">-- Tingkat UKM / Seluruh Divisi (Umum) --</option>
                        <?php foreach ($divisiOptions as $dv): ?>
                            <option value="<?= (int)$dv['id_divisi'] ?>" <?= $idDivisi === (int)$dv['id_divisi'] ? 'selected' : '' ?>>
                                <?= e($dv['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_mulai">Tanggal Mulai <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="<?= e($tanggalMulai) ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_selesai">Tanggal Selesai <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="<?= e($tanggalSelesai) ?>" required>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="lokasi">Lokasi Kegiatan <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="<?= e($lokasi) ?>" required>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="target_kegiatan">Target atau Tujuan Kegiatan</label>
                    <textarea id="target_kegiatan" name="target_kegiatan" rows="2" class="form-control"><?= e($targetKegiatan) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="deskripsi">Deskripsi Lengkap</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control"><?= e($deskripsi) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="keterangan">Keterangan Tambahan</label>
                    <textarea id="keterangan" name="keterangan" rows="2" class="form-control"><?= e($keterangan) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="status">Status Program Kerja <span style="color:#e11d48;">*</span></label>
                    <select id="status" name="status" class="form-control" style="max-width:320px;">
                        <option value="Belum Terlaksana" <?= $statusProgja === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                        <option value="Sedang Terlaksana" <?= $statusProgja === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana (Buka Absensi)</option>
                        <option value="Terlaksana" <?= $statusProgja === 'Terlaksana' ? 'selected' : '' ?>>Terlaksana (Selesai)</option>
                    </select>
                </div>
            </div>

            <div class="form-actions" style="margin-top:24px;display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:600;">
                    Simpan Perubahan
                </button>
                <a href="detail.php?id=<?= $idProgja ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

