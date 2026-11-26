<?php
/**
 * Tambah Program Kerja Kepengurusan Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Tambah Program Kerja Angkatan 2024';
$activeMenu = 'progja';

// Ambil Data Periode Aktif
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan WHERE angkatan = '2024' ORDER BY id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
$idPeriode = (int)($periodeAktif['id_periode'] ?? 1);

// Generate Auto Kode Program Kerja (PRJ-2024-00X)
$stmtLast = $pdo->query("SELECT kode_progja FROM program_kerja WHERE kode_progja LIKE 'PRJ-2024-%' ORDER BY id_progja DESC LIMIT 1");
$lastCode = $stmtLast->fetchColumn();
$nextNum = 1;
if ($lastCode && preg_match('/PRJ-2024-(\d+)/', $lastCode, $m)) {
    $nextNum = ((int)$m[1]) + 1;
}
$autoKode = sprintf('PRJ-2024-%03d', $nextNum);

$errors = [];
$namaProgja      = '';
$kodeProgja      = $autoKode;
$deskripsi       = '';
$penanggungJawab = '';
$idDivisi        = 0;
$tanggalMulai    = date('Y-m-d');
$tanggalSelesai  = date('Y-m-d');
$lokasi          = '';
$targetKegiatan  = '';
$keterangan      = '';
$statusProgja    = 'Belum Terlaksana';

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

    // Cek duplikasi kode_progja
    $cekKode = $pdo->prepare("SELECT COUNT(*) FROM program_kerja WHERE kode_progja = :kd");
    $cekKode->execute([':kd' => $kodeProgja]);
    if ($cekKode->fetchColumn() > 0) {
        $errors[] = "Kode program kerja '{$kodeProgja}' sudah digunakan. Silakan gunakan kode lain.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Buat catatan kegiatan di tabel kegiatan untuk integrasi kalender & jadwal
            $kodeKegiatan = 'KEG-' . $kodeProgja;
            $statusKegiatanMap = [
                'Belum Terlaksana'  => 'Direncanakan',
                'Sedang Terlaksana' => 'Berlangsung',
                'Terlaksana'        => 'Selesai'
            ];
            $stKeg = $statusKegiatanMap[$statusProgja] ?? 'Direncanakan';

            $stmtKeg = $pdo->prepare("
                INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
                VALUES (:kode, :nama, 'Program Kerja', :div, :tgl, '08:00:00', '17:00:00', :lok, :desk, :st)
            ");
            $stmtKeg->execute([
                ':kode' => $kodeKegiatan,
                ':nama' => $namaProgja,
                ':div'  => $idDivisi > 0 ? $idDivisi : null,
                ':tgl'  => $tanggalMulai,
                ':lok'  => $lokasi,
                ':desk' => $deskripsi,
                ':st'   => $stKeg
            ]);
            $idKegiatanBaru = (int)$pdo->lastInsertId();

            // 2. Simpan Program Kerja ke tabel program_kerja
            $stmtPrj = $pdo->prepare("
                INSERT INTO program_kerja (id_periode, kode_progja, nama_progja, deskripsi, penanggung_jawab, id_divisi, tanggal_mulai, tanggal_selesai, lokasi, target_kegiatan, keterangan, status, id_kegiatan)
                VALUES (:id_per, :kode, :nama, :desk, :pj, :div, :tm, :ts, :lok, :tgt, :ket, :st, :id_keg)
            ");
            $stmtPrj->execute([
                ':id_per' => $idPeriode,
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
                ':id_keg' => $idKegiatanBaru
            ]);
            $idProgjaBaru = (int)$pdo->lastInsertId();

            $pdo->commit();
            set_flash('success', "Program kerja '{$namaProgja}' berhasil ditambahkan ke kepengurusan Angkatan 2024.");
            header('Location: detail.php?id=' . $idProgjaBaru);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan program kerja: ' . $e->getMessage();
        }
    }
}

// Opsi Divisi
$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Tambah Program Kerja Baru</h2>
        <p>Tambahkan agenda program kerja resmi kepengurusan UKM Olahraga periode Angkatan 2024.</p>
    </div>
    <div class="action-btns">
        <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Proker</a>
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
        <h3 class="card-title">Form Data Program Kerja Kepengurusan Angkatan 2024</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="tambah.php">
            <?= csrf_field() ?>

            <div style="background:rgba(15,23,42,0.65);padding:16px;border-radius:10px;border:1px solid rgba(255,255,255,0.1);margin-bottom:24px;">
                <div style="font-size:12px;text-transform:uppercase;font-weight:700;color:#94a3b8;letter-spacing:0.5px;margin-bottom:4px;">
                    Informasi Periode Organisasi
                </div>
                <div style="font-weight:700;color:#f8fafc;font-size:15px;">
                    <?= e($periodeAktif['nama_periode'] ?? 'Kepengurusan Periode Angkatan 2024') ?>
                </div>
                <div style="font-size:12.5px;color:#cbd5e1;">
                    Tahun Kepengurusan: <strong>2026 / 2027</strong> • Organisasi: <strong>UKM Olahraga Politeknik Negeri Lampung</strong>
                </div>
            </div>

            <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:18px;">
                <div class="form-group">
                    <label for="kode_progja">Kode Program Kerja <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="kode_progja" name="kode_progja" class="form-control" value="<?= e($kodeProgja) ?>" required placeholder="Contoh: PRJ-2024-001">
                    <small style="color:#64748b;font-size:11.5px;">Kode unik identifikasi program kerja.</small>
                </div>

                <div class="form-group">
                    <label for="nama_progja">Nama Program Kerja <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="nama_progja" name="nama_progja" class="form-control" value="<?= e($namaProgja) ?>" required placeholder="Contoh: Turnamen Futsal Polinela Cup 2024">
                </div>

                <div class="form-group">
                    <label for="penanggung_jawab">Penanggung Jawab (PJ) <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="penanggung_jawab" name="penanggung_jawab" class="form-control" value="<?= e($penanggungJawab) ?>" required placeholder="Nama pengurus atau koordinator kegiatan">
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
                    <small style="color:#64748b;font-size:11.5px;">Pilih cabang divisi jika proker spesifik cabor tertentu.</small>
                </div>

                <div class="form-group">
                    <label for="tanggal_mulai">Tanggal Mulai Pelaksanaan <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="<?= e($tanggalMulai) ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_selesai">Tanggal Selesai Pelaksanaan <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="<?= e($tanggalSelesai) ?>" required>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="lokasi">Lokasi Kegiatan <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="<?= e($lokasi) ?>" required placeholder="Contoh: GOR Futsal Kampus Polinela / Hall Bulu Tangkis">
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="target_kegiatan">Target atau Tujuan Kegiatan</label>
                    <textarea id="target_kegiatan" name="target_kegiatan" rows="2" class="form-control" placeholder="Contoh: Meningkatkan sportivitas, menjaring atlet muda, dan membangun relasi antar kampus."><?= e($targetKegiatan) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="deskripsi">Deskripsi Lengkap Program Kerja</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control" placeholder="Jelaskan gambaran umum, latar belakang, dan alur pelaksanaan kegiatan..."><?= e($deskripsi) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="keterangan">Keterangan Tambahan (Catatan / Anggaran / Panitia)</label>
                    <textarea id="keterangan" name="keterangan" rows="2" class="form-control" placeholder="Catatan teknis, narasumber, atau informasi pendukung lainnya..."><?= e($keterangan) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="status">Status Awal Program Kerja <span style="color:#e11d48;">*</span></label>
                    <select id="status" name="status" class="form-control" style="max-width:320px;">
                        <option value="Belum Terlaksana" <?= $statusProgja === 'Belum Terlaksana' ? 'selected' : '' ?>>
                            Belum Terlaksana (Tahap Perencanaan)
                        </option>
                        <option value="Sedang Terlaksana" <?= $statusProgja === 'Sedang Terlaksana' ? 'selected' : '' ?>>
                            Sedang Terlaksana (Buka Absensi)
                        </option>
                        <option value="Terlaksana" <?= $statusProgja === 'Terlaksana' ? 'selected' : '' ?>>
                            Sudah Terlaksana (Selesai)
                        </option>
                    </select>
                    <small style="color:#64748b;font-size:12px;display:block;margin-top:4px;">
                        * Catatan: Ketika berstatus <em>Sedang Terlaksana</em>, absensi panitia dan anggota dapat langsung diinput di sistem.
                    </small>
                </div>
            </div>

            <div class="form-actions" style="margin-top:24px;display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:600;">
                    Simpan Program Kerja
                </button>
                <a href="index.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

