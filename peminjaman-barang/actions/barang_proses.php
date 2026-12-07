<?php
// actions/barang_proses.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../inventaris.php');
    exit;
}

$aksi = trim($_POST['aksi'] ?? 'tambah');
$allowedKondisi = ['baik', 'rusak ringan', 'rusak berat'];

function upload_foto_barang(string $kodeAcuan, string $fieldName = 'foto_barang'): ?string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file gambar barang.');
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if ((int) $_FILES[$fieldName]['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$fieldName]['tmp_name']);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extMap[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $dir = __DIR__ . '/../assets/img/barang';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
    }

    $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', strtoupper($kodeAcuan));
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
        $oldFile = $dir . '/' . $safeCode . '.' . $oldExt;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    $ext = $extMap[$mime];
    $targetPath = $dir . '/' . $safeCode . '.' . $ext;
    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetPath)) {
        throw new RuntimeException('Gagal memindahkan file gambar ke folder tujuan.');
    }

    return 'assets/img/barang/' . $safeCode . '.' . $ext;
}

try {
    if ($aksi === 'tambah') {
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $kodeBarang = strtoupper(trim($_POST['kode_barang'] ?? ''));
        $barcode = strtoupper(trim($_POST['barcode'] ?? ''));
        $namaBarang = trim($_POST['nama_barang'] ?? '');
        $stok = (int) ($_POST['stok'] ?? 0);
        $kondisi = trim($_POST['kondisi'] ?? 'baik');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($idKategori <= 0 || $kodeBarang === '' || $namaBarang === '' || $stok < 0 || !in_array($kondisi, $allowedKondisi, true)) {
            $_SESSION['flash_err'] = 'Data barang baru belum lengkap atau tidak valid.';
            header('Location: ../inventaris.php');
            exit;
        }

        upload_foto_barang($kodeBarang, 'foto_barang');

        $barcodeParam = $barcode !== '' ? $barcode : null;
        $ketParam = $keterangan !== '' ? $keterangan : null;

        $stmt = $pdo->prepare("
            INSERT INTO barang (id_kategori, kode_barang, barcode, nama_barang, stok, kondisi, keterangan)
            VALUES (:id_kategori, :kode_barang, :barcode, :nama_barang, :stok, :kondisi, :keterangan)
        ");
        $stmt->execute([
            'id_kategori' => $idKategori,
            'kode_barang' => $kodeBarang,
            'barcode'     => $barcodeParam,
            'nama_barang' => $namaBarang,
            'stok'        => $stok,
            'kondisi'     => $kondisi,
            'keterangan'  => $ketParam,
        ]);

        $_SESSION['flash_ok'] = "Barang {$kodeBarang} — {$namaBarang} berhasil ditambahkan.";
    } elseif ($aksi === 'update') {
        $idBarang = (int) ($_POST['id_barang'] ?? 0);
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $barcode = strtoupper(trim($_POST['barcode'] ?? ''));
        $namaBarang = trim($_POST['nama_barang'] ?? '');
        $stok = (int) ($_POST['stok'] ?? 0);
        $kondisi = trim($_POST['kondisi'] ?? 'baik');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($idBarang <= 0 || $idKategori <= 0 || $namaBarang === '' || $stok < 0 || !in_array($kondisi, $allowedKondisi, true)) {
            $_SESSION['flash_err'] = 'Data pembaruan barang tidak valid.';
            header('Location: ../inventaris.php');
            exit;
        }

        $cekKode = $pdo->prepare("SELECT kode_barang FROM barang WHERE id_barang = :id LIMIT 1");
        $cekKode->execute(['id' => $idBarang]);
        $kodeAsli = (string) ($cekKode->fetchColumn() ?: ('BRG_' . $idBarang));

        upload_foto_barang($kodeAsli, 'foto_barang');

        $barcodeParam = $barcode !== '' ? $barcode : null;
        $ketParam = $keterangan !== '' ? $keterangan : null;

        $stmt = $pdo->prepare("
            UPDATE barang
               SET id_kategori = :id_kategori,
                   barcode = :barcode,
                   nama_barang = :nama_barang,
                   stok = :stok,
                   kondisi = :kondisi,
                   keterangan = :keterangan
             WHERE id_barang = :id_barang
        ");
        $stmt->execute([
            'id_kategori' => $idKategori,
            'barcode'     => $barcodeParam,
            'nama_barang' => $namaBarang,
            'stok'        => $stok,
            'kondisi'     => $kondisi,
            'keterangan'  => $ketParam,
            'id_barang'   => $idBarang,
        ]);

        $_SESSION['flash_ok'] = "Data barang #{$idBarang} berhasil diperbarui.";
    } else {
        $_SESSION['flash_err'] = 'Aksi inventaris tidak dikenali.';
    }
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if (preg_match('/1644\s+(.*)$/', $msg, $m)) {
        $msg = trim($m[1]);
    }
    $_SESSION['flash_err'] = 'Gagal menyimpan data inventaris: ' . $msg;
}

header('Location: ../inventaris.php');
exit;