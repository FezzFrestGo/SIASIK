<?php
/**
 * Koneksi database db_aspirasi_klinik
 * Sistem Informasi Aspirasi Klinik Kampus UIN Ar-Raniry
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_aspirasi_klinik');

// Pengaturan sederhana aplikasi
define('BATAS_LAPORAN_HARIAN', 3); // Maksimal laporan per pelapor per hari (anti-spam)
define('SLA_HARI', 3);             // Batas waktu penyelesaian maksimal 3x24 jam

function getConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Koneksi database gagal: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

/**
 * Ambil semua daftar kategori layanan klinik
 */
function getKategoriList() {
    $conn = getConnection();
    $res = $conn->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
    $list = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    return $list;
}
