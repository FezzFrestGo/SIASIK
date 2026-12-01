<?php
/**
 * Riwayat aspirasi pribadi milik pelapor yang sedang login.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pelapor') {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Riwayat Aspirasi Saya - Klinik Kampus';
$base_url = '../';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/aspirasi.php';

$list = getHistoriByPelapor((int) $_SESSION['user_id']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Riwayat Aspirasi Saya</h2>
    <p>Daftar seluruh aspirasi yang pernah Anda kirimkan beserta status verifikasi, progres penanganan, dan tanggapan petugas klinik.</p>

    <div class="table-wrap">
        <?php if (empty($list)): ?>
            <p class="empty-state">Anda belum pernah mengirim aspirasi. <a href="../form-aspirasi.php" style="color: var(--utama);">Kirim aspirasi sekarang</a>.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nomor Tiket</th>
                        <th>Tanggal Kirim</th>
                        <th>Kategori & Lokasi</th>
                        <th>Isi Aspirasi</th>
                        <th>Privasi</th>
                        <th>Verifikasi</th>
                        <th>Status & SLA</th>
                        <th>Tanggapan Klinik</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['kode_tiket']); ?></strong></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['nama_kategori']); ?></strong><br>
                                <small><?php echo htmlspecialchars($row['lokasi']); ?></small>
                            </td>
                            <td>
                                <?php echo nl2br(htmlspecialchars($row['keterangan'])); ?>
                                <?php if (!empty($row['lampiran'])): ?>
                                    <br><a href="../uploads/<?php echo urlencode($row['lampiran']); ?>" target="_blank" style="color: var(--utama); font-size: 0.85rem;">Lihat Lampiran</a>
                                <?php endif; ?>
                            </td>
                            <td><?php echo !empty($row['is_anonim']) ? 'Anonim' : 'Terbuka'; ?></td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($row['verifikasi']); ?>">
                                    <?php echo htmlspecialchars($row['verifikasi']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($row['status']); ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                                <?php if (!empty($row['batas_waktu']) && $row['status'] !== 'Selesai' && $row['verifikasi'] !== 'Spam'): ?>
                                    <br><small>Target: <?php echo date('d/m/Y', strtotime($row['batas_waktu'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['tanggapan'])): ?>
                                    <?php echo nl2br(htmlspecialchars($row['tanggapan'])); ?>
                                    <?php if (!empty($row['ditanggapi_oleh'])): ?>
                                        <br><small><em>Oleh: <?php echo htmlspecialchars($row['ditanggapi_oleh']); ?></em></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
