<?php
// actions/approval_proses.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../peminjaman.php');
    exit;
}

$petugas = current_user();
$idPetugas = (int) ($petugas['id_user'] ?? 0);
$idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
$aksi = trim($_POST['aksi'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');

if ($idPeminjaman <= 0 || !in_array($aksi, ['setujui', 'tolak'], true)) {
    $_SESSION['flash_err'] = 'Data persetujuan tidak valid.';
    header('Location: ../peminjaman.php');
    exit;
}

try {
    if ($aksi === 'setujui') {
        $stmt = $pdo->prepare("CALL sp_setujui_peminjaman(:id_pinjam, :id_petugas)");
        $stmt->execute([
            'id_pinjam'  => $idPeminjaman,
            'id_petugas' => $idPetugas,
        ]);
        $row = $stmt->fetch();
        $stmt->closeCursor();

        $pesan = $row['pesan'] ?? 'Proses persetujuan selesai.';
        if (stripos($pesan, 'GAGAL') === 0) {
            $_SESSION['flash_err'] = $pesan;
        } else {
            $_SESSION['flash_ok'] = $pesan;
        }
    } else {
        $catatanFinal = $catatan !== '' ? $catatan : 'Ditolak oleh petugas';
        $stmt = $pdo->prepare("CALL sp_tolak_peminjaman(:id_pinjam, :id_petugas, :catatan)");
        $stmt->execute([
            'id_pinjam'  => $idPeminjaman,
            'id_petugas' => $idPetugas,
            'catatan'    => $catatanFinal,
        ]);
        $row = $stmt->fetch();
        $stmt->closeCursor();

        $diperbarui = (int) ($row['baris_diperbarui'] ?? 0);
        if ($diperbarui > 0) {
            $_SESSION['flash_ok'] = "Peminjaman #{$idPeminjaman} berhasil ditolak.";
        } else {
            $_SESSION['flash_err'] = "Peminjaman #{$idPeminjaman} tidak dapat ditolak (status bukan menunggu).";
        }
    }
} catch (PDOException $e) {
    $_SESSION['flash_err'] = 'Terjadi kesalahan saat memproses persetujuan: ' . $e->getMessage();
}

header('Location: ../peminjaman.php');
exit;