<?php
/**
 * Halaman Daftar Aspirasi untuk Admin Sistem & Petugas Klinik
 * - Admin: melihat semua laporan (termasuk Belum Diverifikasi & Spam) + identitas asli untuk cek spam.
 * - Petugas Klinik: melihat laporan Valid saja, dan identitas pelapor anonim tetap disembunyikan.
 */
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: ../login.php');
    exit;
}

$role_aktif = $_SESSION['role'];
$is_admin   = ($role_aktif === 'admin');
$page_title = 'Kelola Aspirasi - Klinik Kampus';
$base_url   = '../';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/aspirasi.php';

$filter = [
    'tanggal'     => $_GET['tanggal'] ?? '',
    'bulan'       => $_GET['bulan'] ?? '',
    'kode_tiket'  => trim($_GET['kode_tiket'] ?? ''),
    'id_kategori' => $_GET['id_kategori'] ?? '',
    'status'      => $_GET['status'] ?? '',
    'verifikasi'  => $is_admin ? ($_GET['verifikasi'] ?? '') : 'Valid'
];

$list = getDaftarAspirasi($filter);
$kategori_list = getKategoriList();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Daftar Aspirasi Masuk</h2>
    <p>
        <?php if ($is_admin): ?>
            Sebagai <strong>Admin Sistem</strong>, Anda dapat memverifikasi laporan (Valid/Spam) sekaligus menindaklanjuti aspirasi.
        <?php else: ?>
            Sebagai <strong>Petugas Klinik</strong>, Anda melihat laporan yang telah diverifikasi Admin untuk ditindaklanjuti dan diberi tanggapan.
        <?php endif; ?>
    </p>

    <form method="get" action="aspirasi.php" class="filters">
        <div class="form-group">
            <label>Nomor Tiket</label>
            <input type="text" name="kode_tiket" placeholder="KLN-..." value="<?php echo htmlspecialchars($filter['kode_tiket']); ?>">
        </div>
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?php echo htmlspecialchars($filter['tanggal']); ?>">
        </div>
        <div class="form-group">
            <label>Bulan</label>
            <input type="month" name="bulan" value="<?php echo htmlspecialchars($filter['bulan']); ?>">
        </div>
        <div class="form-group">
            <label>Kategori</label>
            <select name="id_kategori">
                <option value="">Semua</option>
                <?php foreach ($kategori_list as $k): ?>
                    <option value="<?php echo (int)$k['id_kategori']; ?>" <?php echo $filter['id_kategori'] === (string)$k['id_kategori'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($k['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="">Semua</option>
                <option value="Menunggu" <?php echo $filter['status'] === 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                <option value="Diproses" <?php echo $filter['status'] === 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                <option value="Selesai"  <?php echo $filter['status'] === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
        </div>
        <?php if ($is_admin): ?>
        <div class="form-group">
            <label>Verifikasi</label>
            <select name="verifikasi">
                <option value="">Semua</option>
                <option value="Belum" <?php echo $filter['verifikasi'] === 'Belum' ? 'selected' : ''; ?>>Belum</option>
                <option value="Valid" <?php echo $filter['verifikasi'] === 'Valid' ? 'selected' : ''; ?>>Valid</option>
                <option value="Spam"  <?php echo $filter['verifikasi'] === 'Spam' ? 'selected' : ''; ?>>Spam</option>
            </select>
        </div>
        <?php endif; ?>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="aspirasi.php" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <?php if (empty($list)): ?>
            <p class="empty-state">Tidak ada data aspirasi yang sesuai.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Tiket & Tanggal</th>
                        <th>Pelapor</th>
                        <th>Kategori & Lokasi</th>
                        <th>Keterangan</th>
                        <?php if ($is_admin): ?><th>Verifikasi</th><?php endif; ?>
                        <th>Status & SLA</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $row): ?>
                        <?php
                        $lewat_sla = (!empty($row['batas_waktu']) && $row['status'] !== 'Selesai' && $row['verifikasi'] !== 'Spam' && strtotime($row['batas_waktu']) < time());
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($row['kode_tiket']); ?></strong><br>
                                <small><?php echo date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?></small>
                            </td>
                            <td><?php echo formatIdentitasPelapor($row, $is_admin); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['nama_kategori']); ?></strong><br>
                                <small><?php echo htmlspecialchars($row['lokasi']); ?></small>
                            </td>
                            <td>
                                <?php echo nl2br(htmlspecialchars(mb_substr($row['keterangan'], 0, 100))) . (mb_strlen($row['keterangan']) > 100 ? '...' : ''); ?>
                                <?php if (!empty($row['lampiran'])): ?>
                                    <br><a href="../uploads/<?php echo urlencode($row['lampiran']); ?>" target="_blank" style="color: var(--utama); font-size: 0.85rem;">Lihat Bukti</a>
                                <?php endif; ?>
                            </td>
                            <?php if ($is_admin): ?>
                            <td>
                                <span class="badge badge-<?php echo strtolower($row['verifikasi']); ?>">
                                    <?php echo htmlspecialchars($row['verifikasi']); ?>
                                </span>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="badge badge-<?php echo strtolower($row['status']); ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                                <?php if ($lewat_sla): ?>
                                    <br><small style="color: #842029; font-weight: bold;">Melewati SLA!</small>
                                <?php elseif (!empty($row['batas_waktu']) && $row['status'] !== 'Selesai'): ?>
                                    <br><small>Batas: <?php echo date('d/m/Y', strtotime($row['batas_waktu'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="tanggapi.php?id=<?php echo (int)$row['id_aspirasi']; ?>" class="btn btn-primary btn-sm">
                                    <?php echo $is_admin ? 'Verifikasi / Tanggapi' : 'Tanggapi'; ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
