-- ============================================================================
-- DATABASE: ukm_olahraga
-- Sistem Informasi Manajemen UKM Olahraga Berbasis Web (PHP Native + MySQL)
-- ============================================================================

DROP DATABASE IF EXISTS `ukm_olahraga`;
CREATE DATABASE `ukm_olahraga` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ukm_olahraga`;

-- ----------------------------------------------------------------------------
-- 1. Tabel: divisi
-- ----------------------------------------------------------------------------
CREATE TABLE `divisi` (
  `id_divisi` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_divisi` VARCHAR(20) NOT NULL UNIQUE,
  `nama_divisi` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `jadwal_rutin` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel: jabatan
-- ----------------------------------------------------------------------------
CREATE TABLE `jabatan` (
  `id_jabatan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_jabatan` VARCHAR(100) NOT NULL,
  `level_urutan` INT NOT NULL DEFAULT 10,
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel: anggota
-- ----------------------------------------------------------------------------
CREATE TABLE `anggota` (
  `id_anggota` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_anggota` VARCHAR(25) NOT NULL UNIQUE,
  `npm` VARCHAR(25) NOT NULL UNIQUE,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `no_hp` VARCHAR(25) NOT NULL,
  `id_divisi` INT DEFAULT NULL,
  `id_jabatan` INT DEFAULT NULL,
  `angkatan` YEAR NOT NULL,
  `alamat` TEXT DEFAULT NULL,
  `foto_profil` VARCHAR(255) DEFAULT NULL,
  `status_keanggotaan` ENUM('Aktif', 'Non-Aktif', 'Alumni') NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_anggota_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_anggota_jabatan` FOREIGN KEY (`id_jabatan`) REFERENCES `jabatan`(`id_jabatan`) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX `idx_anggota_divisi` (`id_divisi`),
  INDEX `idx_anggota_angkatan` (`angkatan`),
  INDEX `idx_anggota_status` (`status_keanggotaan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel: users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `role` ENUM('admin', 'anggota') NOT NULL DEFAULT 'anggota',
  `id_anggota` INT DEFAULT NULL,
  `status_akun` ENUM('Aktif', 'Non-Aktif') NOT NULL DEFAULT 'Aktif',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel: kegiatan
-- ----------------------------------------------------------------------------
CREATE TABLE `kegiatan` (
  `id_kegiatan` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_kegiatan` VARCHAR(25) NOT NULL UNIQUE,
  `nama_kegiatan` VARCHAR(150) NOT NULL,
  `jenis_kegiatan` ENUM('Latihan Rutin', 'Program Kerja', 'Kegiatan Lainnya') NOT NULL DEFAULT 'Latihan Rutin',
  `id_divisi` INT DEFAULT NULL,
  `tanggal` DATE NOT NULL,
  `waktu_mulai` TIME NOT NULL,
  `waktu_selesai` TIME NOT NULL,
  `lokasi` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `status_kegiatan` ENUM('Direncanakan', 'Berlangsung', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Direncanakan',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_kegiatan_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX `idx_kegiatan_jenis` (`jenis_kegiatan`),
  INDEX `idx_kegiatan_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel: prestasi
-- ----------------------------------------------------------------------------
CREATE TABLE `prestasi` (
  `id_prestasi` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_prestasi` VARCHAR(150) NOT NULL,
  `kategori_peraih` ENUM('Individu', 'Tim / UKM') NOT NULL DEFAULT 'Individu',
  `id_anggota` INT DEFAULT NULL,
  `nama_peraih` VARCHAR(150) NOT NULL,
  `id_divisi` INT DEFAULT NULL,
  `nama_kompetisi` VARCHAR(150) NOT NULL,
  `tingkat_kompetisi` ENUM('Kampus / Internal', 'Regional / Kota', 'Provinsi', 'Nasional', 'Internasional') NOT NULL DEFAULT 'Regional / Kota',
  `peringkat` VARCHAR(80) NOT NULL,
  `tanggal_prestasi` DATE NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `foto_dokumentasi` VARCHAR(255) DEFAULT NULL,
  `file_bukti` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_prestasi_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_prestasi_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX `idx_prestasi_tanggal` (`tanggal_prestasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabel: dokumentasi
-- ----------------------------------------------------------------------------
CREATE TABLE `dokumentasi` (
  `id_dokumentasi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kegiatan` INT DEFAULT NULL,
  `judul_dokumentasi` VARCHAR(150) NOT NULL,
  `kategori_kegiatan` ENUM('Latihan Rutin', 'Program Kerja', 'Kompetisi & Turnamen', 'Kegiatan Lainnya') NOT NULL DEFAULT 'Latihan Rutin',
  `tanggal_kegiatan` DATE NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `uploaded_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dokumentasi_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan`(`id_kegiatan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dokumentasi_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabel: absensi
-- ----------------------------------------------------------------------------
CREATE TABLE `absensi` (
  `id_absensi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kegiatan` INT NOT NULL,
  `id_progja` INT DEFAULT NULL,
  `id_anggota` INT NOT NULL,
  `tipe_absensi` ENUM('Latihan Rutin', 'Program Kerja') NOT NULL DEFAULT 'Latihan Rutin',
  `status_kehadiran` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
  `waktu_absen` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_absensi_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan`(`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_absensi_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `uk_absensi_kegiatan_anggota` (`id_kegiatan`, `id_anggota`),
  INDEX `idx_absensi_tipe` (`tipe_absensi`),
  INDEX `idx_absensi_status` (`status_kehadiran`),
  INDEX `idx_absensi_progja` (`id_progja`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Tabel: periode_kepengurusan
-- ----------------------------------------------------------------------------
CREATE TABLE `periode_kepengurusan` (
  `id_periode` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_periode` VARCHAR(150) NOT NULL,
  `angkatan` VARCHAR(20) NOT NULL DEFAULT '2024',
  `tahun_mulai` YEAR NOT NULL DEFAULT 2024,
  `tahun_selesai` YEAR NOT NULL DEFAULT 2025,
  `status` ENUM('Aktif', 'Selesai') NOT NULL DEFAULT 'Aktif',
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Tabel: program_kerja
-- ----------------------------------------------------------------------------
CREATE TABLE `program_kerja` (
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
  CONSTRAINT `fk_progja_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX `idx_progja_periode` (`id_periode`),
  INDEX `idx_progja_status` (`status`),
  INDEX `idx_progja_tanggal` (`tanggal_mulai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEEDER) UNTUK PENGUJIAN SISTEM
-- ============================================================================

-- 1. Data Divisi Cabang Olahraga
INSERT INTO `divisi` (`id_divisi`, `kode_divisi`, `nama_divisi`, `deskripsi`, `jadwal_rutin`) VALUES
(1, 'DIV-FUTSAL', 'Divisi Futsal', 'Cabang olahraga sepak bola dalam ruangan (Futsal) putra dan putri.', 'Selasa & Jumat, 16:00 - 18:00 WIB'),
(2, 'DIV-BASKET', 'Divisi Bola Basket', 'Cabang olahraga bola basket 5x5 dan 3x3 kampus.', 'Rabu & Sabtu, 15:30 - 18:00 WIB'),
(3, 'DIV-BADMINTON', 'Divisi Bulu Tangkis', 'Cabang olahraga bulu tangkis tunggal, ganda putra/putri, dan campuran.', 'Kamis & Minggu, 16:00 - 19:00 WIB'),
(4, 'DIV-VOLI', 'Divisi Bola Voli', 'Cabang olahraga bola voli indoor putra dan putri.', 'Senin & Kamis, 15:30 - 17:30 WIB'),
(5, 'DIV-PENCAKSILAT', 'Divisi Pencak Silat', 'Cabang olahraga bela diri pencak silat seni dan tanding.', 'Rabu & Sabtu, 16:00 - 18:00 WIB');

-- 2. Data Jabatan Organisasi UKM
INSERT INTO `jabatan` (`id_jabatan`, `nama_jabatan`, `level_urutan`, `deskripsi`) VALUES
(1, 'Ketua Umum', 1, 'Penanggung jawab utama seluruh kegiatan dan administrasi UKM Olahraga.'),
(2, 'Wakil Ketua Umum', 2, 'Mendampingi Ketua Umum dalam koordinasi internal dan eksternal organisasi.'),
(3, 'Sekretaris Umum', 3, 'Mengelola kesekretariatan, surat-menyurat, administrasi data, dan arsip.'),
(4, 'Bendahara Umum', 4, 'Mengelola keuangan, anggaran kegiatan, dan inventaris kas organisasi.'),
(5, 'Koordinator Divisi', 5, 'Memimpin pelaksanaan latihan rutin dan program kerja pada masing-masing cabang olahraga.'),
(6, 'Pengurus Bidang', 6, 'Staf pengurus bidang pengembangan prestasi, humas, dan peralatan.'),
(7, 'Anggota Aktif', 7, 'Anggota resmi UKM Olahraga yang mengikuti kegiatan latihan dan program kerja.');

-- 3. Data Anggota UKM Olahraga
INSERT INTO `anggota` (`id_anggota`, `kode_anggota`, `npm`, `nama_lengkap`, `email`, `no_hp`, `id_divisi`, `id_jabatan`, `angkatan`, `alamat`, `foto_profil`, `status_keanggotaan`) VALUES
(1, 'AGT-2023-001', '2110511001', 'Rizky Pratama Putra', 'rizky.pratama@kampus.ac.id', '081234567801', 1, 1, 2023, 'Jl. Merdeka Raya No. 45, Kota Bandung', NULL, 'Aktif'),
(2, 'AGT-2023-002', '2110511014', 'Nadia Putri Maharani', 'nadia.maharani@kampus.ac.id', '081234567802', 3, 3, 2023, 'Jl. Dago Asri Blok B2 No. 12, Kota Bandung', NULL, 'Aktif'),
(3, 'AGT-2023-003', '2110511028', 'Dimas Aditya Saputra', 'dimas.aditya@kampus.ac.id', '081234567803', 2, 5, 2023, 'Jl. Setiabudi No. 108, Kota Bandung', NULL, 'Aktif'),
(4, 'AGT-2024-004', '2210511005', 'Fajar Ramadhan', 'fajar.ramadhan@kampus.ac.id', '081234567804', 1, 7, 2024, 'Jl. Sukajadi No. 19, Kota Bandung', NULL, 'Aktif'),
(5, 'AGT-2024-005', '2210511019', 'Siti Aisyah Zahra', 'aisyah.zahra@kampus.ac.id', '081234567805', 3, 7, 2024, 'Jl. Cihampelas Indah No. 31, Kota Bandung', NULL, 'Aktif'),
(6, 'AGT-2024-006', '2210511033', 'Bagas Kurniawan', 'bagas.kurniawan@kampus.ac.id', '081234567806', 4, 5, 2024, 'Jl. Buah Batu No. 77, Kota Bandung', NULL, 'Aktif'),
(7, 'AGT-2025-007', '2310511042', 'Kevin Sanjaya Wijaya', 'kevin.wijaya@kampus.ac.id', '081234567807', 3, 7, 2025, 'Jl. Pasteur No. 89, Kota Bandung', NULL, 'Aktif'),
(8, 'AGT-2025-008', '2310511056', 'Arif Rahman Hakim', 'arif.hakim@kampus.ac.id', '081234567808', 5, 5, 2025, 'Jl. Dipatiukur No. 54, Kota Bandung', NULL, 'Aktif'),
(9, 'AGT-2025-009', '2310511061', 'Putri Ayu Lestari', 'putri.lestari@kampus.ac.id', '081234567809', 2, 4, 2025, 'Jl. Tubagus Ismail No. 23, Kota Bandung', NULL, 'Aktif'),
(10, 'AGT-2022-010', '2010511009', 'Hendra Setiawan', 'hendra.setiawan@kampus.ac.id', '081234567810', 1, 7, 2022, 'Jl. Antapani Raya No. 14, Kota Bandung', NULL, 'Alumni');

-- 4. Data Akun Pengguna (Password Default:
--    admin   -> admin123
--    anggota -> memakai nama divisinya (contoh: futsal, badminton, basket, voli, silat)
-- )
INSERT INTO `users` (`id_user`, `username`, `email`, `password`, `nama_lengkap`, `role`, `id_anggota`, `status_akun`) VALUES
(1, 'admin', 'admin@ukmolahraga.ac.id', '$2y$10$04Fz/gioRkGfIiqIB2H7COEaMm9HHjpk1nXoDnLRioJO91FgBD7nK', 'Administrator Pengurus UKM', 'admin', 1, 'Aktif'),
(2, 'rizky', 'rizky.pratama@kampus.ac.id', '$2y$10$04Fz/gioRkGfIiqIB2H7COEaMm9HHjpk1nXoDnLRioJO91FgBD7nK', 'Rizky Pratama Putra', 'admin', 1, 'Aktif'),
(3, 'fajar', 'fajar.ramadhan@kampus.ac.id', '$2y$10$sLw41ne.V.4UI4rI2bV4v.iqJXmNFLyOXRGpBOp0zVdgp3CN5fkZ.', 'Fajar Ramadhan', 'anggota', 4, 'Aktif'),
(4, 'aisyah', 'aisyah.zahra@kampus.ac.id', '$2y$10$jdWzLqaYaeIMxW8zdd.hUOB/5cl4jIsW.xvm7NtX80ojsu2hTLBKu', 'Siti Aisyah Zahra', 'anggota', 5, 'Aktif'),
(5, 'kevin', 'kevin.wijaya@kampus.ac.id', '$2y$10$jdWzLqaYaeIMxW8zdd.hUOB/5cl4jIsW.xvm7NtX80ojsu2hTLBKu', 'Kevin Sanjaya Wijaya', 'anggota', 7, 'Aktif'),
(6, 'nadia', 'nadia.maharani@kampus.ac.id', '$2y$10$jdWzLqaYaeIMxW8zdd.hUOB/5cl4jIsW.xvm7NtX80ojsu2hTLBKu', 'Nadia Putri Maharani', 'anggota', 2, 'Aktif'),
(7, 'dimas', 'dimas.aditya@kampus.ac.id', '$2y$10$6FfrAhOWAsxYTo1HOMZ.tO1r/fOeE/Pr5HMhcTZ5Gy.phKt1yoi5K', 'Dimas Aditya Saputra', 'anggota', 3, 'Aktif'),
(8, 'bagas', 'bagas.kurniawan@kampus.ac.id', '$2y$10$6FfrAhOWAsxYTo1HOMZ.tO1r/fOeE/Pr5HMhcTZ5Gy.phKt1yoi5K', 'Bagas Kurniawan', 'anggota', 6, 'Aktif'),
(9, 'arif', 'arif.hakim@kampus.ac.id', '$2y$10$sLw41ne.V.4UI4rI2bV4v.iqJXmNFLyOXRGpBOp0zVdgp3CN5fkZ.', 'Arif Rahman Hakim', 'anggota', 8, 'Aktif'),
(10, 'putri', 'putri.lestari@kampus.ac.id', '$2y$10$6FfrAhOWAsxYTo1HOMZ.tO1r/fOeE/Pr5HMhcTZ5Gy.phKt1yoi5K', 'Putri Ayu Lestari', 'anggota', 9, 'Aktif'),
(11, 'hendra', 'hendra.setiawan@kampus.ac.id', '$2y$10$sLw41ne.V.4UI4rI2bV4v.iqJXmNFLyOXRGpBOp0zVdgp3CN5fkZ.', 'Hendra Setiawan', 'anggota', 10, 'Aktif');

-- 5. Data Kegiatan (Latihan Rutin, Program Kerja, Kegiatan Lainnya)
INSERT INTO `kegiatan` (`id_kegiatan`, `kode_kegiatan`, `nama_kegiatan`, `jenis_kegiatan`, `id_divisi`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `deskripsi`, `status_kegiatan`) VALUES
(1, 'KEG-LR-001', 'Latihan Rutin Taktik & Fisik Futsal', 'Latihan Rutin', 1, '2026-10-20', '16:00:00', '18:00:00', 'GOR Futsal Kampus Utama', 'Latihan skema transisi bertahan ke menyerang serta peningkatan stamina fisik anggota divisi futsal.', 'Selesai'),
(2, 'KEG-LR-002', 'Latihan Rutin Fundamental & Shooting Basket', 'Latihan Rutin', 2, '2026-10-24', '15:30:00', '18:00:00', 'Lapangan Basket Indoor Kampus', 'Drill fundamental dribbling, lay-up, free throw, dan scrimmage game 5v5.', 'Selesai'),
(3, 'KEG-LR-003', 'Latihan Rutin Footwork & Smash Bulu Tangkis', 'Latihan Rutin', 3, '2026-11-05', '16:00:00', '19:00:00', 'Hall Bulu Tangkis Serbaguna', 'Latihan ketepatan footwork, pukulan dropshot, netting, dan sparring ganda.', 'Selesai'),
(4, 'KEG-PK-001', 'Pekan Olahraga Mahasiswa & Rektor Cup 2026', 'Program Kerja', NULL, '2026-11-01', '08:00:00', '17:00:00', ' Kompleks Sport Center Universitas', 'Program kerja tahunan kejuaraan olahraga antar fakultas se-universitas yang diselenggarakan oleh UKM Olahraga.', 'Selesai'),
(5, 'KEG-PK-002', 'Kemah Bakti & Pelantikan Anggota Baru UKM Olahraga', 'Program Kerja', NULL, '2026-11-15', '07:00:00', '16:00:00', 'Aula Kemahasiswaan & Lapangan Utama', 'Kegiatan penerimaan, pembekalan organisasi, dan pelantikan anggota muda UKM Olahraga.', 'Direncanakan'),
(6, 'KEG-KL-001', 'Pertandingan Persahabatan (Sparring Partner) Antar Kampus', 'Kegiatan Lainnya', 1, '2026-11-22', '15:00:00', '18:00:00', 'GOR Futsal Kota Bandung', 'Ujicoba tanding persahabatan tim futsal dan voli dengan UKM Olahraga universitas mitra.', 'Direncanakan');

-- 6. Data Prestasi Anggota & UKM
INSERT INTO `prestasi` (`id_prestasi`, `nama_prestasi`, `kategori_peraih`, `id_anggota`, `nama_peraih`, `id_divisi`, `nama_kompetisi`, `tingkat_kompetisi`, `peringkat`, `tanggal_prestasi`, `deskripsi`, `foto_dokumentasi`, `file_bukti`) VALUES
(1, 'Juara 1 Futsal Putra Antar Perguruan Tinggi', 'Tim / UKM', 1, 'Tim Futsal Putra UKM Olahraga', 1, 'Liga Mahasiswa Nasional Regional Jawa Barat 2026', 'Provinsi', 'Juara 1 (Medali Emas)', '2026-08-18', 'Berhasil meraih gelar juara pertama setelah mengalahkan 16 tim universitas se-Jawa Barat.', 'foto_prestasi_futsal.svg', 'sertifikat_futsal_jabar.svg'),
(2, 'Juara 2 Tunggal Putra Bulu Tangkis Mahasiswa', 'Individu', 7, 'Kevin Sanjaya Wijaya', 3, 'Kejuaraan Nasional Bulu Tangkis Antar Mahasiswa 2026', 'Nasional', 'Juara 2 (Medali Perak)', '2026-09-12', 'Mewakili kampus pada nomor tunggal putra tingkat nasional dengan pencapaian finalis.', 'foto_prestasi_badminton.svg', 'sertifikat_badminton_nasional.svg'),
(3, 'Juara 1 Tanding Kelas C Dewasa Pencak Silat', 'Individu', 8, 'Arif Rahman Hakim', 5, 'Turnamen Terbuka Pencak Silat Piala Walikota 2026', 'Regional / Kota', 'Juara 1 (Medali Emas)', '2026-10-04', 'Memenangkan kategori tanding putra dewasa kelas C (55-60 kg).', 'foto_prestasi_silat.svg', 'sertifikat_silat_walikota.svg'),
(4, 'Juara 3 Basket Putra 5x5', 'Tim / UKM', 3, 'Tim Basket Putra UKM Olahraga', 2, 'Campus Basketball Championship 2026', 'Provinsi', 'Juara 3 (Medali Perunggu)', '2026-10-25', 'Meraih posisi ketiga terbaik dalam turnamen basket antar perguruan tinggi.', 'foto_prestasi_basket.svg', 'sertifikat_basket_provinsi.svg');

-- 7. Data Dokumentasi Kegiatan
INSERT INTO `dokumentasi` (`id_dokumentasi`, `id_kegiatan`, `judul_dokumentasi`, `kategori_kegiatan`, `tanggal_kegiatan`, `deskripsi`, `file_foto`, `uploaded_by`) VALUES
(1, 1, 'Sesi Latihan Taktik & Sparring Internal Divisi Futsal', 'Latihan Rutin', '2026-10-20', 'Dokumentasi kegiatan latihan rutin anggota divisi futsal di GOR Kampus Utama.', 'dok_latihan_futsal.svg', 1),
(2, 4, 'Pembukaan Turnamen Rektor Cup & Pekan Olahraga Mahasiswa', 'Program Kerja', '2026-11-01', 'Upacara pembukaan dan parade kontingen atlet mahasiswa pada acara puncak Rektor Cup 2026.', 'dok_rektor_cup.svg', 1),
(3, NULL, 'Penyerahan Trofi Juara 1 Liga Futsal Mahasiswa Jawa Barat', 'Kompetisi & Turnamen', '2026-08-18', 'Foto bersama skuad tim futsal dan pengurus UKM Olahraga seusai seremoni penyerahan piala.', 'dok_juara_futsal.svg', 1),
(4, 3, 'Latihan Intensif Persiapan Kejurda Bulu Tangkis', 'Latihan Rutin', '2026-11-05', 'Dokumentasi latihan fisik dan ketangkasan anggota divisi bulu tangkis.', 'dok_latihan_badminton.svg', 1);

-- 8. Data Absensi (Latihan Rutin & Program Kerja)
-- Absensi Kegiatan 1: Latihan Rutin Futsal (tipe_absensi = 'Latihan Rutin')
INSERT INTO `absensi` (`id_kegiatan`, `id_anggota`, `tipe_absensi`, `status_kehadiran`, `waktu_absen`, `keterangan`) VALUES
(1, 1, 'Latihan Rutin', 'Hadir', '2026-10-20 15:55:00', 'Hadir tepat waktu'),
(1, 4, 'Latihan Rutin', 'Hadir', '2026-10-20 16:02:00', 'Mengikuti sesi penuh'),
(1, 2, 'Latihan Rutin', 'Izin',  '2026-10-20 15:30:00', 'Izin menghadiri rapat akademik'),
(1, 3, 'Latihan Rutin', 'Hadir', '2026-10-20 15:58:00', 'Pendampingan koordinasi divisi'),
(1, 5, 'Latihan Rutin', 'Hadir', '2026-10-20 16:00:00', 'Hadir tepat waktu'),
(1, 6, 'Latihan Rutin', 'Sakit', '2026-10-20 14:45:00', 'Surat keterangan dokter'),
(1, 7, 'Latihan Rutin', 'Hadir', '2026-10-20 15:50:00', 'Hadir tepat waktu'),
(1, 8, 'Latihan Rutin', 'Alpa',  '2026-10-20 18:00:00', 'Tanpa keterangan');

-- Absensi Kegiatan 3: Latihan Rutin Bulu Tangkis (tipe_absensi = 'Latihan Rutin')
INSERT INTO `absensi` (`id_kegiatan`, `id_anggota`, `tipe_absensi`, `status_kehadiran`, `waktu_absen`, `keterangan`) VALUES
(3, 1, 'Latihan Rutin', 'Hadir', '2026-11-05 15:55:00', 'Monitoring pengurus'),
(3, 2, 'Latihan Rutin', 'Hadir', '2026-11-05 15:50:00', 'Hadir tepat waktu'),
(3, 4, 'Latihan Rutin', 'Izin',  '2026-11-05 15:10:00', 'Praktikum laboratorium'),
(3, 5, 'Latihan Rutin', 'Hadir', '2026-11-05 15:58:00', 'Latihan penuh'),
(3, 7, 'Latihan Rutin', 'Hadir', '2026-11-05 15:45:00', 'Sparring utama');

-- Absensi Kegiatan 4: Program Kerja Rektor Cup 2026 (tipe_absensi = 'Program Kerja')
INSERT INTO `absensi` (`id_kegiatan`, `id_progja`, `id_anggota`, `tipe_absensi`, `status_kehadiran`, `waktu_absen`, `keterangan`) VALUES
(4, 1, 1, 'Program Kerja', 'Hadir', '2026-11-01 07:30:00', 'Penanggung jawab acara'),
(4, 1, 2, 'Program Kerja', 'Hadir', '2026-11-01 07:35:00', 'Koordinator sekretariat pertandingan'),
(4, 1, 3, 'Program Kerja', 'Hadir', '2026-11-01 07:40:00', 'Koordinator lapangan basket'),
(4, 1, 4, 'Program Kerja', 'Hadir', '2026-11-01 07:50:00', 'Panitia perlengkapan'),
(4, 1, 5, 'Program Kerja', 'Hadir', '2026-11-01 07:45:00', 'Panitia konsumsi & medis'),
(4, 1, 6, 'Program Kerja', 'Hadir', '2026-11-01 07:55:00', 'Wasit & perangkat pertandingan'),
(4, 1, 7, 'Program Kerja', 'Hadir', '2026-11-01 07:48:00', 'Panitia acara & dokumentasi'),
(4, 1, 8, 'Program Kerja', 'Izin',  '2026-11-01 07:15:00', 'Mengikuti kejuaraan daerah'),
(4, 1, 9, 'Program Kerja', 'Hadir', '2026-11-01 07:38:00', 'Bendahara kepanitiaan');

-- 9. Data Periode Kepengurusan
INSERT INTO `periode_kepengurusan` (`id_periode`, `nama_periode`, `angkatan`, `tahun_mulai`, `tahun_selesai`, `status`, `deskripsi`) VALUES
(1, 'Kepengurusan Periode Angkatan 2024', '2024', 2024, 2025, 'Aktif', 'Kepengurusan aktif UKM Olahraga Politeknik Negeri Lampung periode Angkatan 2024.');

-- 10. Data Program Kerja Kepengurusan Angkatan 2024
INSERT INTO `program_kerja` (`id_progja`, `id_periode`, `kode_progja`, `nama_progja`, `deskripsi`, `penanggung_jawab`, `id_divisi`, `tanggal_mulai`, `tanggal_selesai`, `lokasi`, `target_kegiatan`, `keterangan`, `status`, `id_kegiatan`) VALUES
(1, 1, 'PRJ-2024-001', 'Turnamen Futsal Antar Mahasiswa Polinela Cup 2024', 'Kompetisi futsal resmi antar jurusan dan perguruan tinggi yang diselenggarakan oleh kepengurusan UKM Olahraga.', 'Rizky Pratama Putra', 1, '2024-10-15', '2024-10-17', 'GOR Futsal Kampus Polinela', 'Meningkatkan sportivitas, mempererat persahabatan antar mahasiswa, dan menjaring bibit atlet futsal berbakat.', 'Program kerja unggulan divisi futsal periode 2024.', 'Terlaksana', 4),
(2, 1, 'PRJ-2024-002', 'Latihan Gabungan & Coaching Clinic 5 Cabang Olahraga', 'Sesi latihan gabungan lintas divisi olahraga bersama pelatih tamu bersertifikat nasional.', 'Fajar Ramadhan', NULL, '2024-11-10', '2024-11-12', 'Kompleks Olahraga Polinela', 'Peningkatan pemahaman teknik dasar, ketahanan fisik, dan wawasan taktik pertandingan bagi seluruh atlet UKM.', 'Terbuka untuk seluruh anggota aktif angkatan 2024.', 'Sedang Terlaksana', NULL),
(3, 1, 'PRJ-2024-003', 'Kompetisi Antaranggota & Fun Games Internal', 'Ajang perlombaan multi-cabor internal khusus anggota UKM Olahraga untuk memupuk kekompakan tim.', 'Siti Aisyah Zahra', NULL, '2024-11-25', '2024-11-26', 'Lapangan Terbuka Polinela', 'Membangun keakraban, kekompakan, dan jiwa korsa antar pengurus dan anggota baru angkatan 2024.', 'Memperebutkan piala bergilir kepengurusan.', 'Belum Terlaksana', NULL),
(4, 1, 'PRJ-2024-004', 'Pengembangan Minat dan Bakat Atlet Kampus', 'Workshop manajemen latihan mandiri, gizi atlet, dan psikologi tanding menjelang pekan olahraga daerah.', 'Kevin Sanjaya Wijaya', 3, '2024-12-05', '2024-12-06', 'Hall Bulu Tangkis Polinela', 'Membekali atlet dengan wawasan gizi olahraga dan kesiapan mental menghadapi kejuaraan resmi.', 'Menghadirkan narasumber dari KONI daerah.', 'Belum Terlaksana', NULL),
(5, 1, 'PRJ-2024-005', 'Kegiatan Kebersamaan & Malam Keakraban UKM Olahraga', 'Malam temu kangen, evaluasi kinerja setengah periode, dan perakitan rencana aksi program semester genap.', 'Dewi Lestari', NULL, '2024-12-20', '2024-12-21', 'Wisma Kemahasiswaan Polinela', 'Mengevaluasi capaian proker semester ganjil dan mempererat silaturahmi seluruh keluarga besar UKM.', 'Dihadiri dewan pembina dan alumni.', 'Belum Terlaksana', NULL),
(6, 1, 'PRJ-2024-006', 'Program Kerja Divisi: Workshop Perwasitan & Tata Kelola Turnamen', 'Pelatihan dasar perangkat pertandingan (wasit, juri meja, time keeper) cabang voli dan basket.', 'Budi Santoso', 4, '2025-01-10', '2025-01-11', 'Aula Serbaguna Polinela', 'Mencetak kader panitia pelaksana pertandingan yang kredibel dan memahami regulasi terbaru federasi.', 'Sertifikat pelatihan internal UKM.', 'Belum Terlaksana', NULL);

