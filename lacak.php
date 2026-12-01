<?php
/**
 * Halaman Lacak Tiket & Pantauan Aspirasi Publik
 * Identitas pelapor anonim disamarkan dan laporan Spam tidak ditampilkan.
 */
session_start();
$page_title = 'Lacak Tiket Aspirasi - Klinik Kampus';
$base_url = '';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/aspirasi.php';

$tiket_cari = trim($_GET['tiket'] ?? '');
$hasil_tiket = null;
$tidak_ditemukan = false;

if ($tiket_cari !== '') {
    $hasil_tiket = getAspirasiByTiket($tiket_cari);
    if (!$hasil_tiket || $hasil_tiket['verifikasi'] === 'Spam') {
        $hasil_tiket = null;
        $tidak_ditemukan = true;
    }
}

// Daftar aspirasi publik (hanya yang sudah diverifikasi Valid)
$daftar_publik = getDaftarAspirasi(['verifikasi' => 'Valid']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h2>Lacak Status Tiket Aspirasi</h2>
    <p>Masukkan nomor tiket unik untuk melihat perkembangan penanganan laporan Anda.</p>

    <form method="get" action="lacak.php" class="filters">
        <div class="form-group" style="flex: 1; min-width: 220px;">
            <label for="tiket">Nomor Tiket</label>
            <input type="text" id="tiket" name="tiket"
                   value="<?php echo htmlspecialchars($tiket_cari); ?>"
                   placeholder="Contoh: KLN-20261130-1234">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Lacak</button>
            <?php if ($tiket_cari !== ''): ?>
                <a href="lacak.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($tidak_ditemukan): ?>
        <div class="alert alert-danger">Nomor tiket <strong><?php echo htmlspecialchars($tiket_cari); ?></strong> tidak ditemukan.</div>
    <?php elseif ($hasil_tiket): ?>
        <div class="alert alert-info">
            <h3 style="margin-bottom: 0.5rem;">Detail Tiket: <?php echo htmlspecialchars($hasil_tiket['kode_tiket']); ?></h3>
            <p style="margin: 0.25rem 0;">
                <strong>Pelapor:</strong> <?php echo formatIdentitasPelapor($hasil_tiket, false); ?> |
                <strong>Tanggal:</strong> <?php echo date('d/m/Y H:i', strtotime($hasil_tiket['tanggal_input'])); ?>
            </p>
            <p style="margin: 0.25rem 0;">
                <strong>Kategori:</strong> <?php echo htmlspecialchars($hasil_tiket['nama_kategori']); ?> |
                <strong>Lokasi:</strong> <?php echo htmlspecialchars($hasil_tiket['lokasi']); ?>
            </p>
            <p style="margin: 0.25rem 0;">
                <strong>Status:</strong>
                <span class="badge badge-<?php echo strtolower($hasil_tiket['status']); ?>"><?php echo htmlspecialchars($hasil_tiket['status']); ?></span>
                &nbsp;|&nbsp;
                <strong>Verifikasi:</strong>
                <span class="badge badge-<?php echo strtolower($hasil_tiket['verifikasi']); ?>"><?php echo htmlspecialchars($hasil_tiket['verifikasi']); ?></span>
            </p>
            <?php if (!empty($hasil_tiket['batas_waktu'])): ?>
                <p style="margin: 0.25rem 0;">
                    <strong>Batas Waktu Tanggapan (SLA 3&times;24 Jam):</strong> <?php echo date('d/m/Y H:i', strtotime($hasil_tiket['batas_waktu'])); ?>
                </p>
            <?php endif; ?>
            <p style="margin: 0.5rem 0 0.25rem;"><strong>Isi Aspirasi:</strong><br><?php echo nl2br(htmlspecialchars($hasil_tiket['keterangan'])); ?></p>
            <p style="margin: 0.5rem 0 0;">
                <strong>Tanggapan Resmi Klinik:</strong><br>
                <?php echo $hasil_tiket['tanggapan'] ? nl2br(htmlspecialchars($hasil_tiket['tanggapan'])) : 'Belum ada tanggapan resmi.'; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Daftar Aspirasi Terverifikasi (Transparansi Publik)</h3>
    <p style="font-size: 0.9rem; color: var(--teks-redup);">
        Menampilkan aspirasi yang telah diverifikasi Admin. Pelapor yang memilih mode anonim identitasnya disembunyikan.
    </p>

    <div class="table-wrap">
        <?php if (empty($daftar_publik)): ?>
            <p class="empty-state">Belum ada aspirasi terverifikasi yang ditampilkan.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nomor Tiket</th>
                        <th>Tanggal</th>
                        <th>Pelapor</th>
                        <th>Kategori & Lokasi</th>
                        <th>Status</th>
                        <th>Tanggapan Klinik</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_publik as $row): ?>
                        <tr>
                            <td><a href="lacak.php?tiket=<?php echo urlencode($row['kode_tiket']); ?>" style="color: var(--utama); font-weight: bold;"><?php echo htmlspecialchars($row['kode_tiket']); ?></a></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_input'])); ?></td>
                            <td><?php echo formatIdentitasPelapor($row, false); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['nama_kategori']); ?></strong><br>
                                <small><?php echo htmlspecialchars($row['lokasi']); ?></small>
                            </td>
                            <td><span class="badge badge-<?php echo strtolower($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                            <td><?php echo $row['tanggapan'] ? nl2br(htmlspecialchars($row['tanggapan'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
