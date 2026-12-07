<?php
// actions/ajukan_proses.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../katalog.php');
    exit;
}

$user = current_user();
$idUser = (int) ($user['id_user'] ?? 0);
$idBarang = (int) ($_POST['id_barang'] ?? 0);
$jumlah = (int) ($_POST['jumlah'] ?? 0);
$tglPinjam = trim($_POST['tgl_pinjam'] ?? '');
$tglKembali = trim($_POST['tgl_kembali_rencana'] ?? '');

if ($idBarang <= 0 || $jumlah <= 0 || $tglPinjam === '' || $tglKembali === '') {
    $_SESSION['flash_err'] = 'Semua kolom pengajuan wajib diisi dengan benar.';
    header('Location: ../katalog.php');
    exit;
}

if ($tglKembali < $tglPinjam) {
    $_SESSION['flash_err'] = 'Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.';
    header('Location: ../katalog.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        CALL sp_ajukan_peminjaman(:id_user, :id_barang, :jumlah, :tgl_pinjam, :tgl_kembali)
    ");
    $stmt->execute([
        'id_user'     => $idUser,
        'id_barang'   => $idBarang,
        'jumlah'      => $jumlah,
        'tgl_pinjam'  => $tglPinjam,
        'tgl_kembali' => $tglKembali,
    ]);
    $result = $stmt->fetch();
    $stmt->closeCursor();

    $idBaru = $result['id_peminjaman_baru'] ?? null;
    $_SESSION['flash_ok'] = $idBaru
        ? "Pengajuan peminjaman berhasil dikirim (ID Peminjaman #{$idBaru}) dengan status menunggu."
        : 'Pengajuan peminjaman berhasil dikirim.';
} catch (PDOException $e) {
    $msg = $e->getMessage();
    if (preg_match('/1644\s+(.*)$/', $msg, $m)) {
        $msg = trim($m[1]);
    }
    $_SESSION['flash_err'] = 'Gagal mengajukan peminjaman: ' . $msg;
}

header('Location: ../katalog.php');
exit;