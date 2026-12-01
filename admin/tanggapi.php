<?php
/**
 * Halaman Verifikasi & Tanggapan Aspirasi
 * - Admin: dapat mengubah status verifikasi (Belum / Valid / Spam), status proses, dan tanggapan.
 * - Petugas Klinik: dapat mengubah status proses (Menunggu / Diproses / Selesai) dan mengisi tanggapan resmi.
 */
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: ../login.php');
    exit;
}

$role_aktif = $_SESSION['role'];
$is_admin   = ($role_aktif === 'admin');
$page_title = 'Proses & Tanggapi Aspirasi - Klinik Kampus';
$base_url   = '../';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/aspirasi.php';

$id  = (int) ($_GET['id'] ?? 0);
$row = $id ? getAspirasiById($id) : null;

// Petugas hanya boleh mengakses aspirasi yang sudah Valid
if (!$row || (!$is_admin && $row['verifikasi'] !== 'Valid')) {
    header('Location: aspirasi.php');
    exit;
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $verifikasi = $is_admin ? ($_POST['verifikasi'] ?? $row['verifikasi']) : null;
    $status     = $_POST['status'] ?? $row['status'];
    $tanggapan  = trim($_POST['tanggapan'] ?? '');
    $penanggap  = $_SESSION['nama'] . ($is_admin ? ' (Admin)' : ' (Petugas Klinik)');

    $ver_ok  = ($verifikasi === null || in_array($verifikasi, ['Belum', 'Valid', 'Spam'], true));
    $stat_ok = in_array($status, ['Menunggu', 'Diproses', 'Selesai'], true);

    if ($ver_ok && $stat_ok) {
        if (updateAspirasi($id, $verifikasi, $status, $tanggapan === '' ? null : $tanggapan, $penanggap)) {
            $pesan = 'Perubahan berhasil disimpan.';
            $row = getAspirasiById($id);
        } else {
            $pesan = 'Gagal menyimpan perubahan.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Detail & Tanggapan Tiket <?php echo htmlspecialchars($row['kode_tiket']); ?></h2>

    <p>
        <strong>Pelapor:</strong> <?php echo formatIdentitasPelapor($row, $is_admin); ?> |
        <strong>Tanggal Kirim:</strong> <?php echo date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>
    </p>
    <p>
        <strong>Kategori:</strong> <?php echo htmlspecialchars($row['nama_kategori']); ?> |
        <strong>Lokasi:</strong> <?php echo htmlspecialchars($row['lokasi']); ?>
    </p>
    <?php if (!empty($row['batas_waktu'])): ?>
        <p><strong>Batas Waktu Tanggapan (SLA 3&times;24 Jam):</strong> <?php echo date('d/m/Y H:i', strtotime($row['batas_waktu'])); ?></p>
    <?php endif; ?>
    <p><strong>Detail Aspirasi:</strong><br><?php echo nl2br(htmlspecialchars($row['keterangan'])); ?></p>

    <?php if (!empty($row['lampiran'])): ?>
        <p>
            <strong>Lampiran Bukti:</strong>
            <a href="../uploads/<?php echo urlencode($row['lampiran']); ?>" target="_blank" style="color: var(--utama); font-weight: bold;">
                Buka Lampiran (<?php echo htmlspecialchars($row['lampiran']); ?>)
            </a>
        </p>
    <?php endif; ?>

    <hr style="border: 0; border-top: 1px solid var(--garis); margin: 1.25rem 0;">

    <?php if ($pesan): ?>
        <div class="alert alert-auto alert-<?php echo strpos($pesan, 'berhasil') !== false ? 'success' : 'danger'; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="tanggapi.php?id=<?php echo $id; ?>">
        <?php if ($is_admin): ?>
        <div class="form-group">
            <label for="verifikasi">Status Verifikasi (Anti-Spam)</label>
            <select id="verifikasi" name="verifikasi" required>
                <option value="Belum" <?php echo $row['verifikasi'] === 'Belum' ? 'selected' : ''; ?>>Belum Diverifikasi</option>
                <option value="Valid" <?php echo $row['verifikasi'] === 'Valid' ? 'selected' : ''; ?>>Valid (Teruskan ke Petugas Klinik)</option>
                <option value="Spam"  <?php echo $row['verifikasi'] === 'Spam' ? 'selected' : ''; ?>>Spam / Laporan Palsu (Sembunyikan)</option>
            </select>
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="status">Status Penanganan</label>
            <select id="status" name="status" required>
                <option value="Menunggu" <?php echo $row['status'] === 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                <option value="Diproses" <?php echo $row['status'] === 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                <option value="Selesai"  <?php echo $row['status'] === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
        </div>

        <div class="form-group">
            <label for="tanggapan">Tanggapan Resmi Klinik Kampus</label>
            <textarea id="tanggapan" name="tanggapan" rows="4"
                      placeholder="Tuliskan tindak lanjut atau tanggapan resmi untuk pelapor..."><?php echo htmlspecialchars($row['tanggapan'] ?? ''); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="aspirasi.php" class="btn btn-outline">Kembali</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
