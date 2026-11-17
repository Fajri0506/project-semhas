<?php
/**
 * Pengalihan ke Dashboard Anggota Resmi
 */
require_once dirname(__DIR__) . '/config/database.php';
header('Location: ' . BASE_URL . '/anggota/dashboard.php');
exit;
