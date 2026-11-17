<?php
/**
 * Konfigurasi Koneksi Database MySQL & Fungsi Helper
 * Sistem Informasi Manajemen UKM Olahraga Berbasis Web
 * Politeknik Negeri Lampung (2026)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_ukm_olahraga';

// Matikan pelaporan exception otomatis agar bisa kita tangani dan auto-seed bila database belum dibuat
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @mysqli_connect($db_host, $db_user, $db_pass);

if (!$conn) {
    die('<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:24px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:10px;">
        <h3 style="margin-top:0;">Koneksi MySQL Gagal</h3>
        <p>Pastikan aplikasi <strong>XAMPP (Apache & MySQL)</strong> sudah dijalankan.</p>
        <p><small>Pesan Error: ' . htmlspecialchars(mysqli_connect_error()) . '</small></p>
    </div>');
}

// Cek apakah database db_ukm_olahraga sudah ada, jika belum otomatis buat dan import dari file SQL
$db_selected = @mysqli_select_db($conn, $db_name);
if (!$db_selected) {
    $sql_file = __DIR__ . '/../database/db_ukm_olahraga.sql';
    if (file_exists($sql_file)) {
        $sql_contents = file_get_contents($sql_file);
        if (@mysqli_multi_query($conn, $sql_contents)) {
            do {
                if ($res = mysqli_store_result($conn)) {
                    mysqli_free_result($res);
                }
            } while (mysqli_more_results($conn) && mysqli_next_result($conn));
        }
        @mysqli_select_db($conn, $db_name);
    } else {
        die('Database <strong>' . htmlspecialchars($db_name) . '</strong> belum tersedia. Silakan import file <code>database/db_ukm_olahraga.sql</code> melalui phpMyAdmin.');
    }
}

mysqli_set_charset($conn, 'utf8mb4');

/**
 * Fungsi Helper: Escape string untuk keamanan query SQL
 */
function esc($conn, $str) {
    return mysqli_real_escape_string($conn, trim((string)$str));
}

/**
 * Fungsi Helper: Escape output HTML (mencegah XSS)
 */
function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi Helper: Format tanggal Indonesia (contoh: 08 September 2026)
 */
function tgl_indo($tanggal) {
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecahkan = explode('-', substr($tanggal, 0, 10));
    if (count($pecahkan) < 3) return $tanggal;
    return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
}

/**
 * Fungsi Helper: Set & Ambil Flash Message (notifikasi sukses/gagal)
 */
function set_flash($tipe, $pesan) {
    $_SESSION['flash'] = [
        'tipe' => $tipe,
        'pesan' => $pesan
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Fungsi Helper: Cek autentikasi login
 */
function cek_login() {
    if (!isset($_SESSION['user_id'])) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman sistem.');
        header('Location: ../login.php');
        exit;
    }
}

/**
 * Fungsi Helper: Cek hak akses khusus Admin/Pengurus
 */
function cek_admin() {
    cek_login();
    if ($_SESSION['role'] !== 'admin') {
        set_flash('danger', 'Akses ditolak! Halaman tersebut hanya untuk Admin / Pengurus UKM.');
        header('Location: ../anggota_area/dashboard.php');
        exit;
    }
}
?>

