<?php
/**
 * Halaman Login (satu pintu untuk Pelapor, Petugas Klinik, dan Admin)
 * Mendukung password hash (hasil register) maupun password teks biasa (jika diisi manual di database).
 */
session_start();
if (isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$page_title = 'Masuk - Aspirasi Klinik Kampus';
$base_url = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = $_POST['jenis_akun'] ?? 'pelapor';
    $akun  = trim($_POST['akun'] ?? '');
    $pass  = $_POST['password'] ?? '';

    require_once __DIR__ . '/config/database.php';
    $conn = getConnection();

    if ($jenis === 'pengelola') {
        // Login Admin Sistem atau Petugas Klinik
        $stmt = $conn->prepare("SELECT id_pengelola, nama, username, password, role FROM users_pengelola WHERE username = ?");
        $stmt->bind_param("s", $akun);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $hash = $row['password'];
            $valid = (strlen($hash) >= 60 && password_verify($pass, $hash)) || ($hash === $pass);
            if ($valid) {
                $_SESSION['role']    = $row['role']; // 'admin' atau 'petugas'
                $_SESSION['user_id'] = (int) $row['id_pengelola'];
                $_SESSION['nama']    = $row['nama'];
                header('Location: admin/index.php');
                exit;
            }
        }
        $error = 'Username atau password Admin/Petugas salah.';
    } else {
        // Login Pelapor (Mahasiswa / Masyarakat) pakai Email atau NIM/NIK
        $stmt = $conn->prepare("SELECT id_pelapor, nim_nik, nama, email, status_pelapor, password FROM pelapor WHERE email = ? OR nim_nik = ?");
        $stmt->bind_param("ss", $akun, $akun);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $hash = $row['password'];
            $valid = (strlen($hash) >= 60 && password_verify($pass, $hash)) || ($hash === $pass);
            if ($valid) {
                $_SESSION['role']    = 'pelapor';
                $_SESSION['user_id'] = (int) $row['id_pelapor'];
                $_SESSION['nama']    = $row['nama'];
                $_SESSION['nim_nik'] = $row['nim_nik'];
                header('Location: form-aspirasi.php');
                exit;
            }
        }
        $error = 'Email/NIM atau password pelapor salah.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card login-box">
    <h2>Masuk ke Sistem</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="form-group">
            <label for="jenis_akun">Masuk Sebagai</label>
            <select id="jenis_akun" name="jenis_akun">
                <option value="pelapor" <?php echo (($_POST['jenis_akun'] ?? '') !== 'pengelola') ? 'selected' : ''; ?>>Mahasiswa / Masyarakat (Pelapor)</option>
                <option value="pengelola" <?php echo (($_POST['jenis_akun'] ?? '') === 'pengelola') ? 'selected' : ''; ?>>Admin Sistem / Petugas Klinik</option>
            </select>
        </div>

        <div class="form-group">
            <label for="akun">Email / NIM (Pelapor) atau Username (Pengelola)</label>
            <input type="text" id="akun" name="akun" required
                   value="<?php echo htmlspecialchars($_POST['akun'] ?? ''); ?>"
                   placeholder="Masukkan email, NIM/NIK, atau username">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Masukkan password">
        </div>

        <button type="submit" class="btn btn-primary">Masuk</button>
    </form>

    <p style="margin-top: 1rem; font-size: 0.9rem;">
        Belum punya akun pelapor? <a href="register.php" style="color: var(--utama);">Daftar di sini</a>.
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
