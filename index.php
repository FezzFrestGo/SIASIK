<?php
/**
 * Halaman Beranda
 * Menampilkan gambaran layanan aspirasi Klinik Kampus UIN Ar-Raniry, keunggulan sistem, dan SLA.
 */
session_start();
$page_title = 'Beranda - Aspirasi Klinik Kampus UIN Ar-Raniry';
$base_url = '';
$role_aktif = $_SESSION['role'] ?? '';

require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h2>Sistem Informasi Aspirasi Klinik Kampus UIN Ar-Raniry</h2>
    <p>
        Platform digital bagi mahasiswa dan masyarakat kampus untuk menyampaikan keluhan, kritik, dan saran terkait
        pelayanan di <strong>Klinik Kampus UIN Ar-Raniry</strong> secara cepat, terpusat, dan transparan.
    </p>

    <?php if ($role_aktif === 'admin' || $role_aktif === 'petugas'): ?>
        <p>Anda masuk sebagai <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong> (<?php echo $role_aktif === 'admin' ? 'Admin Sistem' : 'Petugas Klinik'; ?>).</p>
        <div class="grid-box">
            <a class="menu-box" href="admin/index.php">Dashboard & Rekap</a>
            <a class="menu-box" href="admin/aspirasi.php">Daftar & Tindak Lanjut Aspirasi</a>
            <a class="menu-box" href="lacak.php">Lacak Nomor Tiket</a>
        </div>
    <?php elseif ($role_aktif === 'pelapor'): ?>
        <p>Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong>.</p>
        <div class="grid-box">
            <a class="menu-box" href="form-aspirasi.php">Kirim Aspirasi Baru</a>
            <a class="menu-box" href="pelapor/histori.php">Lihat Riwayat Saya</a>
            <a class="menu-box" href="lacak.php">Lacak Status Tiket</a>
        </div>
    <?php else: ?>
        <div class="grid-box">
            <a class="menu-box" href="login.php">Masuk untuk Kirim Aspirasi</a>
            <a class="menu-box" href="register.php">Daftar Akun Pelapor</a>
            <a class="menu-box" href="lacak.php">Lacak Status Tiket</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
