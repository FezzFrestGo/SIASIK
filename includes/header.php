<?php
/**
 * Header dan navigasi global
 * Menu menyesuaikan peran: admin, petugas, pelapor, atau tamu (belum login)
 */
if (!isset($page_title)) $page_title = 'Sistem Aspirasi Klinik Kampus UIN Ar-Raniry';
$base = isset($base_url) ? $base_url : '';
$role_aktif = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="<?php echo $base; ?>css/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <h1 class="logo"><a href="<?php echo $base; ?>index.php">SI-ASIK</a></h1>
        <nav class="main-nav">
            <?php if ($role_aktif === 'admin' || $role_aktif === 'petugas'): ?>
                <a href="<?php echo $base; ?>admin/index.php">Dashboard</a>
                <a href="<?php echo $base; ?>admin/aspirasi.php">Kelola Aspirasi</a>
                <a href="<?php echo $base; ?>lacak.php">Lacak Tiket</a>
                <a href="<?php echo $base; ?>logout.php">Keluar (<?php echo htmlspecialchars($_SESSION['nama'] ?? $role_aktif); ?>)</a>
            <?php elseif ($role_aktif === 'pelapor'): ?>
                <a href="<?php echo $base; ?>index.php">Beranda</a>
                <a href="<?php echo $base; ?>form-aspirasi.php">Kirim Aspirasi</a>
                <a href="<?php echo $base; ?>pelapor/histori.php">Riwayat Saya</a>
                <a href="<?php echo $base; ?>lacak.php">Lacak Tiket</a>
                <a href="<?php echo $base; ?>logout.php">Keluar (<?php echo htmlspecialchars($_SESSION['nama'] ?? 'Pelapor'); ?>)</a>
            <?php else: ?>
                <a href="<?php echo $base; ?>index.php">Beranda</a>
                <a href="<?php echo $base; ?>lacak.php">Lacak Tiket</a>
                <a href="<?php echo $base; ?>register.php">Daftar</a>
                <a href="<?php echo $base; ?>login.php">Masuk</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="main-content">
