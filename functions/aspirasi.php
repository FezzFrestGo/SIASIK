<?php
/**
 * Fungsi-fungsi utama pengelolaan aspirasi
 * Sistem Informasi Aspirasi Klinik Kampus UIN Ar-Raniry
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Cek jumlah laporan yang sudah dikirim pelapor hari ini (pencegahan spam)
 */
function hitungLaporanHariIni($id_pelapor) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM input_aspirasi WHERE id_pelapor = ? AND DATE(tanggal_input) = CURDATE()");
    $stmt->bind_param("i", $id_pelapor);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['total'] ?? 0);
}

/**
 * Buat nomor tiket unik, contoh: KLN-20261130-4821
 */
function buatKodeTiket() {
    $conn = getConnection();
    do {
        $kode = 'KLN-' . date('Ymd') . '-' . str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("SELECT 1 FROM input_aspirasi WHERE kode_tiket = ?");
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $ada = $stmt->get_result()->fetch_row();
        $stmt->close();
    } while ($ada);
    return $kode;
}

/**
 * Simpan aspirasi baru dari pelapor dan buat record status + batas waktu (SLA 3x24 jam)
 * Mengembalikan kode_tiket jika berhasil, atau false jika gagal.
 */
function simpanInputAspirasi($id_pelapor, $id_kategori, $lokasi, $keterangan, $lampiran = null, $is_anonim = 0) {
    $conn = getConnection();
    $kode_tiket = buatKodeTiket();
    $batas_waktu = date('Y-m-d H:i:s', strtotime('+' . SLA_HARI . ' days'));

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare(
            "INSERT INTO input_aspirasi (kode_tiket, id_pelapor, id_kategori, lokasi, keterangan, lampiran, is_anonim)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("siisssi", $kode_tiket, $id_pelapor, $id_kategori, $lokasi, $keterangan, $lampiran, $is_anonim);
        if (!$stmt->execute()) {
            $conn->rollback();
            return false;
        }
        $id_pelaporan = (int) $conn->insert_id;
        $stmt->close();

        $stmt2 = $conn->prepare(
            "INSERT INTO aspirasi (id_pelaporan, verifikasi, status, batas_waktu)
             VALUES (?, 'Belum', 'Menunggu', ?)"
        );
        $stmt2->bind_param("is", $id_pelaporan, $batas_waktu);
        if (!$stmt2->execute()) {
            $conn->rollback();
            return false;
        }
        $stmt2->close();

        $conn->commit();
        return $kode_tiket;
    } catch (Exception $e) {
        $conn->rollback();
        return false;
    }
}

/**
 * Update verifikasi (khusus Admin), status, dan tanggapan (Admin / Petugas Klinik)
 */
function updateAspirasi($id_aspirasi, $verifikasi = null, $status = null, $tanggapan = null, $ditanggapi_oleh = null) {
    $conn = getConnection();
    $updates = [];
    $types = '';
    $params = [];

    if ($verifikasi !== null) {
        $updates[] = "verifikasi = ?";
        $types .= 's';
        $params[] = $verifikasi;
    }
    if ($status !== null) {
        $updates[] = "status = ?";
        $types .= 's';
        $params[] = $status;
    }
    if ($tanggapan !== null) {
        $updates[] = "tanggapan = ?";
        $types .= 's';
        $params[] = $tanggapan;
    }
    if ($ditanggapi_oleh !== null) {
        $updates[] = "ditanggapi_oleh = ?";
        $types .= 's';
        $params[] = $ditanggapi_oleh;
    }
    if (empty($updates)) return false;

    $params[] = $id_aspirasi;
    $types .= 'i';
    $sql = "UPDATE aspirasi SET " . implode(', ', $updates) . " WHERE id_aspirasi = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Daftar aspirasi dengan filter (untuk Admin, Petugas, maupun tampilan Publik)
 */
function getDaftarAspirasi($filter = []) {
    $conn = getConnection();
    $sql = "SELECT a.id_aspirasi, a.id_pelaporan, a.verifikasi, a.status, a.tanggapan, a.ditanggapi_oleh,
                   a.batas_waktu, a.tanggal_update,
                   i.kode_tiket, i.lokasi, i.keterangan, i.lampiran, i.is_anonim, i.tanggal_input, i.id_kategori,
                   k.nama_kategori, p.nim_nik, p.nama AS nama_pelapor, p.status_pelapor
            FROM aspirasi a
            JOIN input_aspirasi i ON a.id_pelaporan = i.id_pelaporan
            JOIN kategori k ON i.id_kategori = k.id_kategori
            JOIN pelapor p ON i.id_pelapor = p.id_pelapor
            WHERE 1=1";
    $params = [];
    $types = '';

    if (!empty($filter['tanggal'])) {
        $sql .= " AND DATE(i.tanggal_input) = ?";
        $params[] = $filter['tanggal'];
        $types .= 's';
    }
    if (!empty($filter['bulan'])) {
        $sql .= " AND DATE_FORMAT(i.tanggal_input, '%Y-%m') = ?";
        $params[] = $filter['bulan'];
        $types .= 's';
    }
    if (!empty($filter['kode_tiket'])) {
        $sql .= " AND i.kode_tiket LIKE ?";
        $params[] = '%' . $filter['kode_tiket'] . '%';
        $types .= 's';
    }
    if (isset($filter['id_kategori']) && $filter['id_kategori'] !== '') {
        $sql .= " AND i.id_kategori = ?";
        $params[] = (int) $filter['id_kategori'];
        $types .= 'i';
    }
    if (!empty($filter['status'])) {
        $sql .= " AND a.status = ?";
        $params[] = $filter['status'];
        $types .= 's';
    }
    if (!empty($filter['verifikasi'])) {
        $sql .= " AND a.verifikasi = ?";
        $params[] = $filter['verifikasi'];
        $types .= 's';
    }
    if (!empty($filter['hanya_non_spam'])) {
        $sql .= " AND a.verifikasi != 'Spam'";
    }

    $sql .= " ORDER BY i.tanggal_input DESC";

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($sql);
    }

    $list = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    if (isset($stmt)) $stmt->close();
    return $list;
}

/**
 * Histori aspirasi milik pelapor tertentu
 */
function getHistoriByPelapor($id_pelapor) {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT a.id_aspirasi, a.verifikasi, a.status, a.tanggapan, a.ditanggapi_oleh, a.batas_waktu, a.tanggal_update,
                i.kode_tiket, i.lokasi, i.keterangan, i.lampiran, i.is_anonim, i.tanggal_input, k.nama_kategori
         FROM aspirasi a
         JOIN input_aspirasi i ON a.id_pelaporan = i.id_pelaporan
         JOIN kategori k ON i.id_kategori = k.id_kategori
         WHERE i.id_pelapor = ?
         ORDER BY i.tanggal_input DESC"
    );
    $stmt->bind_param("i", $id_pelapor);
    $stmt->execute();
    $res = $stmt->get_result();
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $list[] = $row;
    }
    $stmt->close();
    return $list;
}

/**
 * Cari satu aspirasi berdasarkan nomor tiket unik (untuk fitur Lacak Tiket)
 */
function getAspirasiByTiket($kode_tiket) {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT a.*, i.kode_tiket, i.lokasi, i.keterangan, i.lampiran, i.is_anonim, i.tanggal_input,
                k.nama_kategori, p.nim_nik, p.nama AS nama_pelapor, p.status_pelapor
         FROM aspirasi a
         JOIN input_aspirasi i ON a.id_pelaporan = i.id_pelaporan
         JOIN kategori k ON i.id_kategori = k.id_kategori
         JOIN pelapor p ON i.id_pelapor = p.id_pelapor
         WHERE i.kode_tiket = ?"
    );
    $stmt->bind_param("s", $kode_tiket);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

/**
 * Ambil satu aspirasi berdasarkan id_aspirasi
 */
function getAspirasiById($id_aspirasi) {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT a.*, i.kode_tiket, i.lokasi, i.keterangan, i.lampiran, i.is_anonim, i.tanggal_input, i.id_kategori,
                k.nama_kategori, p.nim_nik, p.nama AS nama_pelapor, p.email AS email_pelapor, p.status_pelapor
         FROM aspirasi a
         JOIN input_aspirasi i ON a.id_pelaporan = i.id_pelaporan
         JOIN kategori k ON i.id_kategori = k.id_kategori
         JOIN pelapor p ON i.id_pelapor = p.id_pelapor
         WHERE a.id_aspirasi = ?"
    );
    $stmt->bind_param("i", $id_aspirasi);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

/**
 * Rekap jumlah aspirasi per kategori (untuk Dashboard Admin/Petugas)
 */
function getRekapPerKategori() {
    $conn = getConnection();
    $sql = "SELECT k.nama_kategori,
                   COUNT(a.id_aspirasi) AS total,
                   SUM(CASE WHEN a.status = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
                   SUM(CASE WHEN a.status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
                   SUM(CASE WHEN a.status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
            FROM kategori k
            LEFT JOIN input_aspirasi i ON k.id_kategori = i.id_kategori
            LEFT JOIN aspirasi a ON i.id_pelaporan = a.id_pelaporan AND a.verifikasi != 'Spam'
            GROUP BY k.id_kategori, k.nama_kategori
            ORDER BY k.nama_kategori ASC";
    $res = $conn->query($sql);
    $list = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    return $list;
}

/**
 * Helper: Tampilkan identitas pelapor dengan menjaga privasi (anonim)
 * $lihat_asli = true hanya untuk Admin guna validasi anti-spam.
 */
function formatIdentitasPelapor($row, $lihat_asli = false) {
    if (!empty($row['is_anonim'])) {
        if ($lihat_asli) {
            return htmlspecialchars($row['nama_pelapor']) . ' (' . htmlspecialchars($row['nim_nik']) . ') [Anonim]';
        }
        return 'Anonim (Identitas Disamarkan)';
    }
    return htmlspecialchars($row['nama_pelapor']) . ' (' . htmlspecialchars($row['status_pelapor']) . ')';
}
