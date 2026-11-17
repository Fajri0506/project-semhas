<?php
/**
 * Halaman Login Sistem Informasi Manajemen UKM Olahraga
 * Mengarahkan ke halaman login resmi auth/login.php
 */

require_once __DIR__ . '/config/database.php';
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
