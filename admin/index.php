<?php
/**
 * Dashboard Admin Sistem & Petugas Klinik Kampus
 * Menampilkan ringkasan status, laporan belum diverifikasi, dan rekap sederhana per kategori.
 */
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: ../login.php');
    exit;
}

$role_aktif = $_SESSION['role'];
$page_title = 'Dashboard Pengelola - Aspirasi Klinik Kampus';
$base_url = '../';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/aspirasi.php';

$conn = getConnection();
$total     = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE verifikasi != 'Spam'")->fetch_assoc()['n'];
$belum_ver = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE verifikasi = 'Belum'")->fetch_assoc()['n'];
$menunggu  = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE status = 'Menunggu' AND verifikasi != 'Spam'")->fetch_assoc()['n'];
$diproses  = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE status = 'Diproses' AND verifikasi != 'Spam'")->fetch_assoc()['n'];
$selesai   = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE status = 'Selesai' AND verifikasi != 'Spam'")->fetch_assoc()['n'];
$spam      = (int) $conn->query("SELECT COUNT(*) AS n FROM aspirasi WHERE verifikasi = 'Spam'")->fetch_assoc()['n'];

$rekap_kategori = getRekapPerKategori();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Dashboard <?php echo $role_aktif === 'admin' ? 'Admin Sistem' : 'Petugas Klinik Kampus'; ?></h2>
    <p>Ringkasan aspirasi dan pengaduan layanan <strong>Klinik Kampus UIN Ar-Raniry</strong> (Target SLA: Verifikasi 1&times;24 jam, Penyelesaian 3&times;24 jam).</p>

    <div class="grid-box">
        <div class="stat-box">
            <strong>Total Aspirasi</strong>
            <p class="angka"><?php echo $total; ?></p>
        </div>
        <div class="stat-box">
            <strong>Belum Diverifikasi</strong>
            <p class="angka"><?php echo $belum_ver; ?></p>
        </div>
        <div class="stat-box">
            <strong>Menunggu</strong>
            <p class="angka"><?php echo $menunggu; ?></p>
        </div>
        <div class="stat-box">
            <strong>Diproses</strong>
            <p class="angka"><?php echo $diproses; ?></p>
        </div>
        <div class="stat-box">
            <strong>Selesai</strong>
            <p class="angka"><?php echo $selesai; ?></p>
        </div>
        <?php if ($role_aktif === 'admin'): ?>
        <div class="stat-box">
            <strong>Ditandai Spam</strong>
            <p class="angka"><?php echo $spam; ?></p>
        </div>
        <?php endif; ?>
    </div>

    <div class="grid-box" style="margin-top: 1.25rem;">
        <a class="menu-box" href="aspirasi.php">Kelola & Tanggapi Aspirasi</a>
        <?php if ($role_aktif === 'admin'): ?>
            <a class="menu-box" href="aspirasi.php?verifikasi=Belum">Cek Laporan Belum Diverifikasi (<?php echo $belum_ver; ?>)</a>
        <?php else: ?>
            <a class="menu-box" href="aspirasi.php?status=Menunggu">Lihat Aspirasi Menunggu (<?php echo $menunggu; ?>)</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h3>Rekap Sederhana per Kategori Layanan</h3>
    <div class="table-wrap">
        <?php if (empty($rekap_kategori)): ?>
            <p class="empty-state">Belum ada data kategori di database.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kategori Layanan</th>
                        <th>Total</th>
                        <th>Menunggu</th>
                        <th>Diproses</th>
                        <th>Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekap_kategori as $rk): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($rk['nama_kategori']); ?></td>
                            <td><strong><?php echo (int) $rk['total']; ?></strong></td>
                            <td><?php echo (int) $rk['menunggu']; ?></td>
                            <td><?php echo (int) $rk['diproses']; ?></td>
                            <td><?php echo (int) $rk['selesai']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
