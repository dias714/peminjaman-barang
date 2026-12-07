<?php
// actions/kembali_proses.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pengembalian.php');
    exit;
}

$petugas = current_user();
$idPetugas = (int) ($petugas['id_user'] ?? 0);
$idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
$tglKembali = trim($_POST['tgl_kembali'] ?? '');
$kondisi = trim($_POST['kondisi_kembali'] ?? 'baik');

$allowedKondisi = ['baik', 'rusak ringan', 'rusak berat'];

if ($idPeminjaman <= 0 || $tglKembali === '' || !in_array($kondisi, $allowedKondisi, true)) {
    $_SESSION['flash_err'] = 'Data pengembalian belum lengkap atau tidak valid.';
    header('Location: ../pengembalian.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        CALL sp_proses_pengembalian(:id_pinjam, :id_petugas, :tgl_kembali, :kondisi)
    ");
    $stmt->execute([
        'id_pinjam'   => $idPeminjaman,
        'id_petugas'  => $idPetugas,
        'tgl_kembali' => $tglKembali,
        'kondisi'     => $kondisi,
    ]);
    $hasil = $stmt->fetch();
    $stmt->closeCursor();

    $hariTerlambat = (int) ($hasil['hari_terlambat'] ?? 0);
    $denda = (float) ($hasil['denda'] ?? 0);

    $_SESSION['flash_ok'] = sprintf(
        'Pengembalian #%d berhasil diproses. Terlambat: %d hari | Denda: Rp %s.',
        $idPeminjaman,
        $hariTerlambat,
        number_format($denda, 0, ',', '.')
    );
} catch (PDOException $e) {
    $msg = $e->getMessage();
    if (preg_match('/1644\s+(.*)$/', $msg, $m)) {
        $msg = trim($m[1]);
    }
    $_SESSION['flash_err'] = 'Gagal memproses pengembalian: ' . $msg;
}

header('Location: ../pengembalian.php');
exit;