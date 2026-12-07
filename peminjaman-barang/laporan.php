<?php
// laporan.php
$pageTitle = 'Laporan Peminjaman & Log';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';

$user = current_user();
$role = $user['role'] ?? 'peminjam';

$statusFilter = trim($_GET['status'] ?? '');
$searchPeminjam = trim($_GET['peminjam'] ?? '');
$allowedStatus = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

$sql = "SELECT * FROM v_laporan_peminjaman WHERE 1=1";
$params = [];

if ($role === 'peminjam') {
    $sql .= " AND peminjam = :nama_user";
    $params['nama_user'] = $user['nama_lengkap'];
} elseif ($searchPeminjam !== '') {
    $sql .= " AND peminjam LIKE :peminjam";
    $params['peminjam'] = '%' . $searchPeminjam . '%';
}

if (in_array($statusFilter, $allowedStatus, true)) {
    $sql .= " AND status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporan = $stmt->fetchAll();

// Hitung total denda pada hasil yang tampil
$totalDenda = 0.0;
foreach ($laporan as $lapRow) {
    $totalDenda += (float) ($lapRow['denda'] ?? 0);
}

// Log aktivitas untuk admin dan petugas
$logs = [];
if (in_array($role, ['admin', 'petugas'], true)) {
    $logs = $pdo->query("
        SELECT
          l.id_log,
          u.nama_lengkap AS pelaku,
          l.aktivitas,
          l.keterangan,
          l.waktu
        FROM log_aktivitas AS l
        LEFT JOIN users AS u
          ON l.id_user = u.id_user
        ORDER BY l.id_log DESC
        LIMIT 20
    ")->fetchAll();
}
?>

<style>
  .filter-form {
    display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 14px;
  }
  .filter-form select, .filter-form input {
    padding: 8px 11px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px;
  }
  .btn {
    padding: 8px 13px; border: none; border-radius: 8px; font-size: 13px;
    font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block;
  }
  .btn-primary { background: #2563EB; color: #FFFFFF; }
  .btn-primary:hover { background: #1D4ED8; }
  .btn-secondary { background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; }
  .summary-strip {
    display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 14px;
    font-size: 13px; color: #334155; background: #F8FAFC;
    border: 1px solid #E2E8F0; padding: 10px 14px; border-radius: 8px;
  }
</style>

<div class="page-head">
  <h1>Laporan Peminjaman &amp; Log Aktivitas</h1>
  <p>Rekap data transaksi dari view <code>v_laporan_peminjaman</code> dan jejak aktivitas otomatis pada <code>log_aktivitas</code>.</p>
</div>

<div class="card" style="margin-bottom:20px;">
  <h2 style="margin:0 0 12px;font-size:16px;">Rekap Peminjaman &amp; Denda</h2>

  <form method="GET" class="filter-form">
    <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
      <input
        type="text"
        name="peminjam"
        value="<?= htmlspecialchars($searchPeminjam) ?>"
        placeholder="Cari nama peminjam..."
      >
    <?php endif; ?>

    <select name="status">
      <option value="">-- Semua Status --</option>
      <?php foreach ($allowedStatus as $stOpt): ?>
        <option value="<?= $stOpt ?>" <?= $statusFilter === $stOpt ? 'selected' : '' ?>>
          <?= ucfirst($stOpt) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Terapkan</button>
    <a href="laporan.php" class="btn btn-secondary">Reset</a>
  </form>

  <div class="summary-strip">
    <span>Jumlah baris: <strong><?= count($laporan) ?></strong></span>
    <span>Total denda tampil: <strong>Rp <?= number_format($totalDenda, 0, ',', '.') ?></strong></span>
  </div>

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
          <th>Tgl Kembali</th>
          <th>Denda</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($laporan)): ?>
          <tr><td colspan="10" style="text-align:center;color:#64748B;">Belum ada data laporan yang sesuai.</td></tr>
        <?php else: ?>
          <?php foreach ($laporan as $row): ?>
            <?php $st = htmlspecialchars($row['status']); ?>
            <tr>
              <td>#<?= (int) $row['id_peminjaman'] ?></td>
              <td><?= htmlspecialchars($row['peminjam']) ?></td>
              <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
              <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
              <td><?= (int) $row['jumlah'] ?></td>
              <td><?= htmlspecialchars($row['tgl_pinjam']) ?></td>
              <td><?= htmlspecialchars($row['tgl_kembali_rencana']) ?></td>
              <td><?= htmlspecialchars($row['tgl_kembali'] ?? '-') ?></td>
              <td>Rp <?= number_format((float) $row['denda'], 0, ',', '.') ?></td>
              <td><span class="badge-status st-<?= $st ?>"><?= $st ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (in_array($role, ['admin', 'petugas'], true)): ?>
  <div class="card">
    <h2 style="margin:0 0 12px;font-size:16px;">Log Aktivitas Sistem (20 Terbaru)</h2>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>ID Log</th>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Aktivitas</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($logs)): ?>
            <tr><td colspan="5" style="text-align:center;color:#64748B;">Belum ada log aktivitas.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $lg): ?>
              <tr>
                <td>#<?= (int) $lg['id_log'] ?></td>
                <td><?= htmlspecialchars($lg['waktu']) ?></td>
                <td><?= htmlspecialchars($lg['pelaku'] ?? 'Sistem') ?></td>
                <td><strong><?= htmlspecialchars($lg['aktivitas']) ?></strong></td>
                <td><?= htmlspecialchars($lg['keterangan'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>