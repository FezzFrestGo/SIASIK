<?php
/**
 * Form Kirim Aspirasi (khusus pelapor yang sudah login)
 * Fitur: batas maks laporan harian (anti-spam), upload bukti foto/dokumen, opsi anonim, dan nomor tiket unik.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pelapor') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/aspirasi.php';

$page_title = 'Kirim Aspirasi - Klinik Kampus UIN Ar-Raniry';
$base_url = '';
$id_pelapor = (int) $_SESSION['user_id'];
$tiket_baru = '';
$error = '';

$jumlah_hari_ini = hitungLaporanHariIni($id_pelapor);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $lokasi      = trim($_POST['lokasi'] ?? '');
    $keterangan  = trim($_POST['keterangan'] ?? '');
    $is_anonim   = isset($_POST['is_anonim']) ? 1 : 0;
    $nama_file   = null;

    if ($jumlah_hari_ini >= BATAS_LAPORAN_HARIAN) {
        $error = 'Batas pengiriman tercapai (maksimal ' . BATAS_LAPORAN_HARIAN . ' aspirasi per hari untuk mencegah spam).';
    } elseif (!$id_kategori) {
        $error = 'Pilih kategori layanan terlebih dahulu.';
    } elseif ($lokasi === '') {
        $error = 'Bagian/lokasi di klinik wajib diisi.';
    } elseif (strlen($keterangan) < 15) {
        $error = 'Detail kronologi/aspirasi minimal 15 karakter agar mudah ditindaklanjuti.';
    } else {
        // Proses upload lampiran bukti jika ada
        if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['lampiran']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Gagal mengunggah file lampiran.';
            } elseif ($_FILES['lampiran']['size'] > 2 * 1024 * 1024) {
                $error = 'Ukuran file lampiran maksimal 2 MB.';
            } else {
                $ext = strtolower(pathinfo($_FILES['lampiran']['name'], PATHINFO_EXTENSION));
                $izin = ['jpg', 'jpeg', 'png', 'pdf'];
                if (!in_array($ext, $izin, true)) {
                    $error = 'Format lampiran hanya diperbolehkan: JPG, JPEG, PNG, atau PDF.';
                } else {
                    $dir = __DIR__ . '/uploads';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $nama_file = 'bukti_' . date('YmdHis') . '_' . rand(100, 999) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['lampiran']['tmp_name'], $dir . '/' . $nama_file)) {
                        $error = 'Tidak dapat menyimpan file lampiran.';
                        $nama_file = null;
                    }
                }
            }
        }

        if ($error === '') {
            $kode = simpanInputAspirasi($id_pelapor, $id_kategori, $lokasi, $keterangan, $nama_file, $is_anonim);
            if ($kode) {
                $tiket_baru = $kode;
                $jumlah_hari_ini++;
                $_POST = [];
            } else {
                $error = 'Gagal menyimpan aspirasi. Silakan coba lagi.';
            }
        }
    }
}

$kategori_list = getKategoriList();

require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h2>Form Aspirasi & Pengaduan Klinik Kampus</h2>
    <p>
        Sampaikan keluhan, kritik, atau saran terkait layanan <strong>Klinik Kampus UIN Ar-Raniry</strong>.
        Kuota pengiriman Anda hari ini: <strong><?php echo $jumlah_hari_ini; ?> / <?php echo BATAS_LAPORAN_HARIAN; ?></strong>.
    </p>

    <?php if ($tiket_baru): ?>
        <div class="alert alert-success">
            <strong>Aspirasi berhasil dikirim!</strong><br>
            Nomor Tiket Anda: <strong><?php echo htmlspecialchars($tiket_baru); ?></strong><br>
            Simpan nomor tiket ini untuk memantau status di menu <a href="lacak.php?tiket=<?php echo urlencode($tiket_baru); ?>" style="color: var(--utama); font-weight: bold;">Lacak Tiket</a> atau <a href="pelapor/histori.php" style="color: var(--utama); font-weight: bold;">Riwayat Saya</a>.<br>
            <small>Target verifikasi awal: 1&times;24 jam kerja | Target penyelesaian: 3&times;24 jam kerja.</small>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Function kalau kategorinya kosong -->
    <?php if (empty($kategori_list)): ?>
        <div class="alert alert-info">
            Belum ada data kategori di database. Silakan tambahkan kategori layanan terlebih dahulu di <code>kategori</code>.
        </div>
    <?php endif; ?>

    <form method="post" action="form-aspirasi.php" enctype="multipart/form-data">
        <div class="form-group">
            <label for="id_kategori">Kategori Layanan Klinik</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori_list as $k): ?>
                    <option value="<?php echo (int)$k['id_kategori']; ?>" <?php echo (isset($_POST['id_kategori']) && (int)$_POST['id_kategori'] === (int)$k['id_kategori']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($k['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="lokasi">Bagian / Lokasi di Klinik</label>
            <input type="text" id="lokasi" name="lokasi" required maxlength="100"
                   value="<?php echo htmlspecialchars($_POST['lokasi'] ?? ''); ?>"
                   placeholder="Contoh: Loket Pendaftaran, Ruang Tunggu, Poli Umum, Apotek Klinik">
        </div>

        <div class="form-group">
            <label for="keterangan">Detail Keluhan / Aspirasi</label>
            <textarea id="keterangan" name="keterangan" required
                      placeholder="Jelaskan kronologi kejadian, keluhan, atau saran perbaikan secara jelas..."><?php echo htmlspecialchars($_POST['keterangan'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="lampiran">Lampiran Bukti Foto / Dokumen (Opsional, maks. 2 MB)</label>
            <input type="file" id="lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.pdf">
            <span class="hint">Format yang didukung: JPG, JPEG, PNG, atau PDF. Lampiran membantu admin memverifikasi laporan.</span>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="is_anonim" value="1" <?php echo !empty($_POST['is_anonim']) ? 'checked' : ''; ?>>
                <span><strong>Kirim sebagai Anonim</strong> (Samarkan nama dan NIM/NIK saya dari publik & petugas klinik)</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary" <?php echo (empty($kategori_list) || $jumlah_hari_ini >= BATAS_LAPORAN_HARIAN) ? 'disabled' : ''; ?>>
            Kirim Aspirasi
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
