<?php
/**
 * Pendaftaran akun pelapor (Mahasiswa / Masyarakat Kampus)
 * Diperlukan agar setiap pengirim aspirasi terverifikasi untuk mencegah spam.
 */
session_start();
if (isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$page_title = 'Daftar Akun Pelapor - Aspirasi Klinik Kampus';
$base_url = '';
$error = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_nik = trim($_POST['nim_nik'] ?? '');
    $nama    = trim($_POST['nama'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $status  = trim($_POST['status_pelapor'] ?? 'Mahasiswa');
    $pass    = $_POST['password'] ?? '';

    if ($nim_nik === '' || $nama === '' || $email === '' || $pass === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        require_once __DIR__ . '/config/database.php';
        $conn = getConnection();

        $cek = $conn->prepare("SELECT 1 FROM pelapor WHERE nim_nik = ? OR email = ?");
        $cek->bind_param("ss", $nim_nik, $email);
        $cek->execute();
        $sudah_ada = $cek->get_result()->fetch_row();
        $cek->close();

        // Cek Data yang sudah ada
        if ($sudah_ada) {
            $error = 'NIM/NIK atau email tersebut sudah terdaftar.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO pelapor (nim_nik, nama, email, status_pelapor, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nim_nik, $nama, $email, $status, $hash);
            if ($stmt->execute()) {
                $sukses = true;
                $_POST = [];
            } else {
                $error = 'Pendaftaran gagal. Silakan coba lagi.';
            }
            $stmt->close();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card login-box">
    <h2>Daftar Akun Pelapor</h2>
    <p style="font-size: 0.9rem; color: var(--teks-redup);">
        Gunakan NIM/NIK dan email aktif agar akun terverifikasi. Saat melapor, Anda tetap dapat memilih mode <strong>Anonim</strong>.
    </p>

    <?php if ($sukses): ?>
        <div class="alert alert-success">
            Pendaftaran berhasil! Silakan <a href="login.php" style="color: var(--utama); font-weight: bold;">masuk di sini</a> untuk mengirim aspirasi.
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="register.php">
        <div class="form-group">
            <label for="nim_nik">NIM / NIK</label>
            <input type="text" id="nim_nik" name="nim_nik" required maxlength="20"
                   value="<?php echo htmlspecialchars($_POST['nim_nik'] ?? ''); ?>"
                   placeholder="Contoh: 260705001">
        </div>
        <div class="form-group">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" required maxlength="100"
                   value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>"
                   placeholder="Nama lengkap Anda">
        </div>
        <div class="form-group">
            <label for="email">Email Aktif</label>
            <input type="email" id="email" name="email" required maxlength="100"
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                   placeholder="nama@gmail.com">
        </div>
        <div class="form-group">
            <label for="status_pelapor">Status Pelapor</label>
            <select id="status_pelapor" name="status_pelapor">
                <option value="Mahasiswa" <?php echo (($_POST['status_pelapor'] ?? '') === 'Mahasiswa') ? 'selected' : ''; ?>>Mahasiswa</option>
                <option value="Dosen / Staf" <?php echo (($_POST['status_pelapor'] ?? '') === 'Dosen / Staf') ? 'selected' : ''; ?>>Dosen / Staf Kampus</option>
                <option value="Masyarakat Umum" <?php echo (($_POST['status_pelapor'] ?? '') === 'Masyarakat Umum') ? 'selected' : ''; ?>>Masyarakat Umum</option>
            </select>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
        </div>
        <button type="submit" class="btn btn-primary">Daftar</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
