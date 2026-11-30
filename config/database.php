<?php
/**
 * Konfigurasi Database & Helper Global
 * Sistem Informasi Manajemen UKM Olahraga Berbasis Web
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

// Deteksi Base URL secara otomatis agar fleksibel dijalankan di XAMPP (localhost/ukm-olahraga atau ukm_olahraga) maupun Built-in Server
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (preg_match('#^/(ukm[-_]olahraga)#i', $scriptName, $matches)) {
    define('BASE_URL', '/' . $matches[1]);
} elseif (strpos($scriptName, '/ukm-olahraga') !== false) {
    define('BASE_URL', '/ukm-olahraga');
} elseif (strpos($scriptName, '/ukm_olahraga') !== false) {
    define('BASE_URL', '/ukm_olahraga');
} else {
    define('BASE_URL', '');
}

define('ROOT_PATH', dirname(__DIR__));

// Konfigurasi Koneksi MySQL (XAMPP Default)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ukm_olahraga');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Membuat koneksi PDO ke MySQL
 * Dilengkapi auto-installer skema database.sql apabila database belum dibuat di XAMPP
 */
function getDBConnection(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Auto-migration dijalankan sekali saja per eksekusi PHP agar cepat dan ringan
        static $migrated = false;
        if (!$migrated) {
            $migrated = true;

            // Auto-migration: Pastikan kolom 'foto_dokumentasi' ada di tabel 'prestasi'
            try {
                $checkCol = $pdo->query("SHOW COLUMNS FROM `prestasi` LIKE 'foto_dokumentasi'");
                if ($checkCol && $checkCol->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE `prestasi` ADD COLUMN `foto_dokumentasi` VARCHAR(255) NULL AFTER `deskripsi`");
                }
            } catch (Exception $colEx) {
                // Abaikan jika tabel prestasi belum dibuat
            }

            // Auto-migration: Pastikan tabel periode_kepengurusan dan program_kerja tersedia (Fitur Kepengurusan Angkatan 2024)
            try {
                $checkPeriode = $pdo->query("SHOW TABLES LIKE 'periode_kepengurusan'");
                if ($checkPeriode && $checkPeriode->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `periode_kepengurusan` (
                          `id_periode` INT AUTO_INCREMENT PRIMARY KEY,
                          `nama_periode` VARCHAR(150) NOT NULL,
                          `angkatan` VARCHAR(20) NOT NULL DEFAULT '2024',
                          `tahun_mulai` YEAR NOT NULL DEFAULT 2024,
                          `tahun_selesai` YEAR NOT NULL DEFAULT 2025,
                          `status` ENUM('Aktif', 'Selesai') NOT NULL DEFAULT 'Aktif',
                          `deskripsi` TEXT DEFAULT NULL,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                        INSERT INTO `periode_kepengurusan` (`id_periode`, `nama_periode`, `angkatan`, `tahun_mulai`, `tahun_selesai`, `status`, `deskripsi`)
                        VALUES (1, 'Kepengurusan Periode Angkatan 2024', '2024', 2026, 2027, 'Aktif', 'Kepengurusan aktif UKM Olahraga Politeknik Negeri Lampung periode Angkatan 2024.');
                    ");
                }

                $checkProgja = $pdo->query("SHOW TABLES LIKE 'program_kerja'");
                if ($checkProgja && $checkProgja->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `program_kerja` (
                          `id_progja` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_periode` INT NOT NULL DEFAULT 1,
                          `kode_progja` VARCHAR(30) NOT NULL UNIQUE,
                          `nama_progja` VARCHAR(150) NOT NULL,
                          `deskripsi` TEXT DEFAULT NULL,
                          `penanggung_jawab` VARCHAR(120) NOT NULL,
                          `id_divisi` INT DEFAULT NULL,
                          `tanggal_mulai` DATE NOT NULL,
                          `tanggal_selesai` DATE NOT NULL,
                          `lokasi` VARCHAR(150) NOT NULL,
                          `target_kegiatan` TEXT DEFAULT NULL,
                          `keterangan` TEXT DEFAULT NULL,
                          `status` ENUM('Belum Terlaksana', 'Sedang Terlaksana', 'Terlaksana') NOT NULL DEFAULT 'Belum Terlaksana',
                          `id_kegiatan` INT DEFAULT NULL,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                          INDEX `idx_progja_periode` (`id_periode`),
                          INDEX `idx_progja_status` (`status`),
                          INDEX `idx_progja_tanggal` (`tanggal_mulai`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                        INSERT INTO `program_kerja` (`id_progja`, `id_periode`, `kode_progja`, `nama_progja`, `deskripsi`, `penanggung_jawab`, `id_divisi`, `tanggal_mulai`, `tanggal_selesai`, `lokasi`, `target_kegiatan`, `keterangan`, `status`, `id_kegiatan`)
                        VALUES
                        (1, 1, 'PRJ-2024-001', 'Turnamen Futsal Antar Mahasiswa Polinela Cup 2024', 'Kompetisi futsal resmi antar jurusan dan perguruan tinggi yang diselenggarakan oleh kepengurusan UKM Olahraga.', 'Rizky Pratama Putra', 1, '2024-10-15', '2024-10-17', 'GOR Futsal Kampus Polinela', 'Meningkatkan sportivitas, mempererat persahabatan antar mahasiswa, dan menjaring bibit atlet futsal berbakat.', 'Program kerja unggulan divisi futsal periode 2024.', 'Terlaksana', 4),
                        (2, 1, 'PRJ-2024-002', 'Latihan Gabungan & Coaching Clinic 5 Cabang Olahraga', 'Sesi latihan gabungan lintas divisi olahraga bersama pelatih tamu bersertifikat nasional.', 'Fajar Ramadhan', NULL, '2024-11-10', '2024-11-12', 'Kompleks Olahraga Polinela', 'Peningkatan pemahaman teknik dasar, ketahanan fisik, dan wawasan taktik pertandingan bagi seluruh atlet UKM.', 'Terbuka untuk seluruh anggota aktif angkatan 2024.', 'Sedang Terlaksana', NULL),
                        (3, 1, 'PRJ-2024-003', 'Kompetisi Antaranggota & Fun Games Internal', 'Ajang perlombaan multi-cabor internal khusus anggota UKM Olahraga untuk memupuk kekompakan tim.', 'Siti Aisyah Zahra', NULL, '2024-11-25', '2024-11-26', 'Lapangan Terbuka Polinela', 'Membangun keakraban, kekompakan, dan jiwa korsa antar pengurus dan anggota baru angkatan 2024.', 'Memperebutkan piala bergilir kepengurusan.', 'Belum Terlaksana', NULL),
                        (4, 1, 'PRJ-2024-004', 'Pengembangan Minat dan Bakat Atlet Kampus', 'Workshop manajemen latihan mandiri, gizi atlet, dan psikologi tanding menjelang pekan olahraga daerah.', 'Kevin Sanjaya Wijaya', 3, '2024-12-05', '2024-12-06', 'Hall Bulu Tangkis Polinela', 'Membekali atlet dengan wawasan gizi olahraga dan kesiapan mental menghadapi kejuaraan resmi.', 'Menghadirkan narasumber dari KONI daerah.', 'Belum Terlaksana', NULL),
                        (5, 1, 'PRJ-2024-005', 'Kegiatan Kebersamaan & Malam Keakraban UKM Olahraga', 'Malam temu kangen, evaluasi kinerja setengah periode, dan perakitan rencana aksi program semester genap.', 'Dewi Lestari', NULL, '2024-12-20', '2024-12-21', 'Wisma Kemahasiswaan Polinela', 'Mengevaluasi capaian proker semester ganjil dan mempererat silaturahmi seluruh keluarga besar UKM.', 'Dihadiri dewan pembina dan alumni.', 'Belum Terlaksana', NULL),
                        (6, 1, 'PRJ-2024-006', 'Program Kerja Divisi: Workshop Perwasitan & Tata Kelola Turnamen', 'Pelatihan dasar perangkat pertandingan (wasit, juri meja, time keeper) cabang voli dan basket.', 'Budi Santoso', 4, '2025-01-10', '2025-01-11', 'Aula Serbaguna Polinela', 'Mencetak kader panitia pelaksana pertandingan yang kredibel dan memahami regulasi terbaru federasi.', 'Sertifikat pelatihan internal UKM.', 'Belum Terlaksana', NULL);
                    ");
                }

                // Pastikan kolom id_progja tersedia pada tabel absensi
                $checkAbsensiCol = $pdo->query("SHOW COLUMNS FROM `absensi` LIKE 'id_progja'");
                if ($checkAbsensiCol && $checkAbsensiCol->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE `absensi` ADD COLUMN `id_progja` INT NULL AFTER `id_kegiatan`, ADD INDEX `idx_absensi_progja` (`id_progja`)");
                    $pdo->exec("UPDATE `absensi` SET `id_progja` = 1 WHERE `id_kegiatan` = 4");
                }
            } catch (Exception $migEx) {
                // Abaikan jika migrasi tabel gagal sementara
            }

            // Auto-migration: Update password akun anggota memakai nama divisinya (misal: 'futsal', 'basket', 'badminton', 'voli', 'silat')
            try {
                $stmtUsers = $pdo->query("
                    SELECT u.id_user, u.username, d.nama_divisi
                    FROM users u
                    INNER JOIN anggota a ON u.id_anggota = a.id_anggota
                    INNER JOIN divisi d ON a.id_divisi = d.id_divisi
                    WHERE u.role = 'anggota'
                ");
                if ($stmtUsers) {
                    $anggotaList = $stmtUsers->fetchAll();
                    foreach ($anggotaList as $ag) {
                        $divName = strtolower($ag['nama_divisi']);
                        $divSlug = 'futsal';
                        if (strpos($divName, 'futsal') !== false) {
                            $divSlug = 'futsal';
                        } elseif (strpos($divName, 'basket') !== false) {
                            $divSlug = 'basket';
                        } elseif (strpos($divName, 'badminton') !== false || strpos($divName, 'bulu tangkis') !== false) {
                            $divSlug = 'badminton';
                        } elseif (strpos($divName, 'voli') !== false) {
                            $divSlug = 'voli';
                        } elseif (strpos($divName, 'silat') !== false) {
                            $divSlug = 'silat';
                        } else {
                            $divSlug = strtolower(trim(str_replace('divisi', '', $divName))) ?: 'anggota';
                        }

                        $newHash = password_hash($divSlug, PASSWORD_DEFAULT);
                        $updUser = $pdo->prepare("UPDATE users SET password = :pw WHERE id_user = :id");
                        $updUser->execute([':pw' => $newHash, ':id' => $ag['id_user']]);
                    }
                }
            } catch (Exception $pwEx) {
                // Abaikan jika tabel users/anggota/divisi belum siap
            }

            // Auto-migration: Pastikan setiap anggota di tabel anggota memiliki akun di tabel users
            try {
                $stmtMissing = $pdo->query("
                    SELECT a.*, d.nama_divisi 
                    FROM anggota a
                    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
                    LEFT JOIN users u ON a.id_anggota = u.id_anggota
                    WHERE u.id_user IS NULL
                ");
                if ($stmtMissing) {
                    $missingUsers = $stmtMissing->fetchAll();
                    foreach ($missingUsers as $m) {
                        $firstName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $m['nama_lengkap'])[0]));
                        $uName = $firstName;
                        $chkU = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
                        $chkU->execute([':u' => $uName]);
                        if ((int)$chkU->fetchColumn() > 0) {
                            $uName = $firstName . substr($m['npm'], -3);
                        }

                        $divName = strtolower($m['nama_divisi'] ?? '');
                        $divSlug = 'futsal';
                        if (strpos($divName, 'basket') !== false) $divSlug = 'basket';
                        elseif (strpos($divName, 'badminton') !== false || strpos($divName, 'bulu tangkis') !== false) $divSlug = 'badminton';
                        elseif (strpos($divName, 'voli') !== false) $divSlug = 'voli';
                        elseif (strpos($divName, 'silat') !== false) $divSlug = 'silat';
                        elseif (strpos($divName, 'futsal') !== false) $divSlug = 'futsal';

                        $pwHash = password_hash($divSlug, PASSWORD_DEFAULT);
                        $insU = $pdo->prepare("
                            INSERT INTO users (username, email, password, nama_lengkap, role, id_anggota, status_akun)
                            VALUES (:u, :e, :p, :nama, 'anggota', :id_agt, 'Aktif')
                        ");
                        $insU->execute([
                            ':u' => $uName,
                            ':e' => $m['email'] ?: $uName . '@kampus.ac.id',
                            ':p' => $pwHash,
                            ':nama' => $m['nama_lengkap'],
                            ':id_agt' => $m['id_anggota']
                        ]);
                    }
                }
            } catch (Exception $syncEx) {}
        }

        return $pdo;
    } catch (PDOException $e) {
        // Jika error karena database 'ukm_olahraga' belum ada (SQLSTATE 42000 / 1049)
        if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $initPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4", DB_USER, DB_PASS, $options);
                $sqlFile = ROOT_PATH . '/database.sql';
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $initPdo->exec($sql);
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                    return $pdo;
                }
            } catch (PDOException $innerEx) {
                die(renderDatabaseErrorPage($innerEx->getMessage()));
            }
        }
        die(renderDatabaseErrorPage($e->getMessage()));
    }
}

/**
 * Tampilan informasi jika MySQL XAMPP belum dinyalakan
 */
function renderDatabaseErrorPage(string $errorMsg): string
{
    $safeError = htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koneksi Database Terputus - UKM Olahraga</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; max-width: 580px; padding: 32px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.4); }
        h2 { margin-top: 0; color: #38bdf8; }
        p { line-height: 1.6; color: #cbd5e1; }
        .code { background: #0f172a; padding: 12px 16px; border-radius: 8px; font-family: monospace; color: #f87171; margin: 16px 0; font-size: 13px; overflow-x: auto; }
        ol { color: #cbd5e1; line-height: 1.7; }
        .btn { display: inline-block; margin-top: 12px; padding: 10px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Koneksi Database MySQL Belum Aktif</h2>
        <p>Sistem Informasi Manajemen UKM Olahraga tidak dapat terhubung ke server MySQL.</p>
        <div class="code">{$safeError}</div>
        <p><strong>Langkah Penyelesaian di XAMPP:</strong></p>
        <ol>
            <li>Buka aplikasi <strong>XAMPP Control Panel</strong>.</li>
            <li>Klik tombol <strong>Start</strong> pada modul <strong>Apache</strong> dan <strong>MySQL</strong>.</li>
            <li>Database <code>ukm_olahraga</code> akan otomatis dibuat dari <code>database.sql</code> saat halaman ini dimuat ulang, atau Anda dapat mengimpor <code>database.sql</code> melalui <strong>phpMyAdmin</strong>.</li>
        </ol>
        <a href="" class="btn">Muat Ulang Halaman</a>
    </div>
</body>
</html>
HTML;
}

// Inisialisasi variabel global $pdo
$pdo = getDBConnection();

// ============================================================================
// FUNGSI HELPER KEAMANAN & UTILITAS (XSS, CSRF, FLASH MESSAGE, UPLOAD FILE)
// ============================================================================

/**
 * Sanitasi output HTML untuk mencegah serangan XSS
 */
function e(?string $string): string
{
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat dan mengambil token CSRF
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF untuk form
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validasi token CSRF pada request POST
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            set_flash('danger', 'Sesi keamanan formulir (CSRF Token) tidak valid atau telah kedaluwarsa. Silakan ulangi kembali.');
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/index.php')));
            exit;
        }
    }
}

/**
 * Menyimpan pesan notifikasi (flash message) ke dalam session
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan notifikasi dari session
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format tanggal ke Bahasa Indonesia (contoh: 10 November 2026)
 */
function format_tanggal(?string $date, bool $cetakHari = false): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $hari = [
        1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
    ];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return $date;
    }
    $tgl = date('j', $timestamp);
    $bln = $bulan[(int)date('n', $timestamp)] ?? '';
    $thn = date('Y', $timestamp);
    if ($cetakHari) {
        $namaHari = $hari[(int)date('N', $timestamp)] ?? '';
        return "{$namaHari}, {$tgl} {$bln} {$thn}";
    }
    return "{$tgl} {$bln} {$thn}";
}

/**
 * Helper validasi dan upload file gambar/dokumen secara aman
 */
function upload_file(array $file, string $subFolder, array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'pdf'], int $maxSizeMB = 3): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => false, 'filename' => null, 'message' => 'Tidak ada file yang dipilih.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'filename' => null, 'message' => 'Terjadi kesalahan saat mengunggah file (Kode: ' . $file['error'] . ').'];
    }

    $maxBytes = $maxSizeMB * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        return ['status' => false, 'filename' => null, 'message' => "Ukuran file maksimal adalah {$maxSizeMB} MB."];
    }

    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return [
            'status'   => false,
            'filename' => null,
            'message'  => 'Format file tidak didukung. Gunakan format: ' . strtoupper(implode(', ', $allowedExts)) . '.'
        ];
    }

    // Validasi MIME Type tambahan
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'image/jpeg', 'image/png', 'image/webp', 'image/svg+xml', 'application/pdf'
    ];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['status' => false, 'filename' => null, 'message' => 'Tipe konten file tidak valid atau rusak.'];
    }

    $targetDir = ROOT_PATH . '/uploads/' . trim($subFolder, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newFilename = $subFolder . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['status' => false, 'filename' => null, 'message' => 'Gagal menyimpan file ke direktori server.'];
    }

    return ['status' => true, 'filename' => $newFilename, 'message' => 'File berhasil diunggah.'];
}

