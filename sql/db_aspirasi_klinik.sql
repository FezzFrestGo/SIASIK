CREATE DATABASE IF NOT EXISTS db_aspirasi_klinik;
USE db_aspirasi_klinik;

CREATE TABLE users_pengelola (
    id_pengelola INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas'
);

CREATE TABLE pelapor (
    id_pelapor INT AUTO_INCREMENT PRIMARY KEY,
    nim_nik VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    status_pelapor VARCHAR(50) NOT NULL DEFAULT 'Mahasiswa',
    password VARCHAR(255) NOT NULL
);

CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(60) NOT NULL
);

CREATE TABLE input_aspirasi (
    id_pelaporan INT AUTO_INCREMENT PRIMARY KEY,
    kode_tiket VARCHAR(25) NOT NULL UNIQUE,
    id_pelapor INT NOT NULL,
    id_kategori INT NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    keterangan TEXT NOT NULL,
    lampiran VARCHAR(255) NULL,
    is_anonim TINYINT(1) NOT NULL DEFAULT 0,
    tanggal_input DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelapor) REFERENCES pelapor(id_pelapor) ON DELETE CASCADE,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE
);

CREATE TABLE aspirasi (
    id_aspirasi INT AUTO_INCREMENT PRIMARY KEY,
    id_pelaporan INT NOT NULL UNIQUE,
    verifikasi ENUM('Belum', 'Valid', 'Spam') NOT NULL DEFAULT 'Belum',
    status ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    tanggapan TEXT NULL,
    ditanggapi_oleh VARCHAR(100) NULL,
    batas_waktu DATETIME NULL,
    tanggal_update DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelaporan) REFERENCES input_aspirasi(id_pelaporan) ON DELETE CASCADE
);
