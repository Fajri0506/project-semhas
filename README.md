# Sistem Informasi Manajemen UKM Olahraga Berbasis Web
**Proyek Mandiri — Program Studi Manajemen Informatika, Jurusan Teknologi Informasi, Politeknik Negeri Lampung (2026)**

## Tim Penyusun
1. **Desty Angelina** (24781038) — *Perencanaan / Analisis Kebutuhan*
2. **Fajri Kurniawan** (24781040) — *Implementasi / Programming*
3. **Jonatan Danang Eka Saputra Turnip** (24781044) — *Desain Sistem / UI*
4. **Umi Khoirullatifah** (24781060) — *Database & Penyusunan Laporan*

---

## Cara Menjalankan di XAMPP
1. Pastikan **Apache** dan **MySQL** pada aplikasi **XAMPP Control Panel** sudah berstatus **Running (Hijau)**.
2. Salin atau pindahkan seluruh isi folder proyek ini ke dalam folder `C:\xampp\htdocs\ukm_olahraga` (atau buat symbolic link ke `htdocs`).
3. Buka browser dan akses:
   `http://localhost/ukm_olahraga/`
4. **Otomatisasi Database**: Saat halaman pertama kali dibuka, file `config/koneksi.php` akan otomatis membuat database `db_ukm_olahraga` beserta seluruh tabel dan data contoh (dummy data) dari `database/db_ukm_olahraga.sql`.
   *(Jika ingin mengimpor manual via phpMyAdmin, buat database `db_ukm_olahraga` lalu import file `database/db_ukm_olahraga.sql`).*

## Akun Login Sistem
| Role Pengguna | Username / NPM | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin / Pengurus** | `admin` atau `24781038` / `24781040` / `24781044` / `24781060` | `123456` | Kelola Anggota, Divisi, Jabatan, Kegiatan, Absensi, Prestasi, Dokumentasi, Cetak Laporan |
| **Anggota UKM** | `25781009` (atau NPM anggota lainnya) | `123456` | Lihat Kartu Anggota, Jadwal Latihan Divisi, dan Riwayat Kehadiran Pribadi |

