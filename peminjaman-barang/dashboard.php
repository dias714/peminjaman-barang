<?php
// dashboard.php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';

$user = current_user();
$role = $user['role'] ?? 'peminjam';

$invStmt = $pdo->query("
    SELECT
      COUNT(*) AS jenis_barang,
      COALESCE(SUM(stok_tersedia), 0) AS total_stok_tersedia,
      COALESCE(SUM(sedang_dipinjam), 0) AS total_sedang_dipinjam,
      COALESCE(SUM(total_aset), 0) AS total_aset
    FROM v_inventaris_barang
");
$inv = $invStmt->fetch();

$aktifStmt = $pdo->prepare("SELECT fn_pinjam_aktif(:uid) AS aktif");
$aktifStmt->execute(['uid' => $user['id_user']]);
$pinjamAktifUser = (int) ($aktifStmt->fetch()['aktif'] ?? 0);

if ($role === 'peminjam') {
    $lapStmt = $pdo->prepare("
        SELECT * FROM v_laporan_peminjaman
         WHERE peminjam = :nama
         ORDER BY id_peminjaman DESC
         LIMIT 8
    ");
    $lapStmt->execute(['nama' => $user['nama_lengkap']]);
} else {
    $lapStmt = $pdo->query("
        SELECT * FROM v_laporan_peminjaman
         ORDER BY id_peminjaman DESC
         LIMIT 8
    ");
}
$riwayat = $lapStmt->fetchAll();
?>

<div class="page-head">
  <h1>Selamat datang, <?= htmlspecialchars($user['nama_lengkap']) ?></h1>
  <p>Ringkasan inventaris, status peminjaman aktif, dan aktivitas terbaru pada <code>db_peminjaman_barang</code>.</p>
</div>

<div class="grid-3">
  <div class="card">
    <div class="stat-label">Peminjaman Aktif Anda</div>
    <div class="stat-value"><?= $pinjamAktifUser ?> / 3</div>
    <div class="stat-sub">Batas maksimal pengajuan aktif</div>
  </div>
  <div class="card">
    <div class="stat-label">Stok Barang Tersedia</div>
    <div class="stat-value"><?= (int) $inv['total_stok_tersedia'] ?></div>
    <div class="stat-sub">Dari <?= (int) $inv['jenis_barang'] ?> jenis barang</div>
  </div>
  <div class="card">
    <div class="stat-label">Sedang Dipinjam &amp; Total Aset</div>
    <div class="stat-value"><?= (int) $inv['total_sedang_dipinjam'] ?> <span style="font-size:15px;font-weight:500;color:#64748B;">/ <?= (int) $inv['total_aset'] ?></span></div>
    <div class="stat-sub">Unit dipinjam dari total aset</div>
  </div>
</div>

<div class="card">
  <h2 style="margin:0 0 14px;font-size:16px;">Aktivitas Peminjaman Terbaru</h2>
  <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Peminjam</th>
          <th>Barang</th>
          <th>Kategori</th>
          <th>Jumlah</th>
          <th>Tgl Pinjam</th>
          <th>Rencana Kembali</th>
          <th>Denda</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($riwayat)): ?>
          <tr><td colspan="9" style="text-align:center;color:#64748B;">Belum ada data peminjaman.</td></tr>
        <?php else: ?>
          <?php foreach ($riwayat as $row): ?>
            <?php $st = htmlspecialchars($row['status']); ?>
            <tr>
              <td>#<?= (int) $row['id_peminjaman'] ?></td>
              <td><?= htmlspecialchars($row['peminjam']) ?></td>
              <td><?= htmlspecialchars($row['nama_barang']) ?></td>
              <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
              <td><?= (int) $row['jumlah'] ?></td>
              <td><?= htmlspecialchars($row['tgl_pinjam']) ?></td>
              <td><?= htmlspecialchars($row['tgl_kembali_rencana']) ?></td>
              <td>Rp <?= number_format((float) $row['denda'], 0, ',', '.') ?></td>
              <td><span class="badge-status st-<?= $st ?>"><?= $st ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>