<?php
// peminjaman.php
$pageTitle = 'Persetujuan Peminjaman';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';
require_role(['admin', 'petugas']);

$filterStatus = trim($_GET['status'] ?? '');
$allowedStatus = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

$sql = "
    SELECT
      p.id_peminjaman,
      u_pinjam.nama_lengkap AS nama_peminjam,
      b.kode_barang,
      b.barcode,
      b.nama_barang,
      b.stok AS stok_sekarang,
      p.jumlah,
      p.tgl_pinjam,
      p.tgl_kembali_rencana,
      u_petugas.nama_lengkap AS nama_petugas,
      p.status,
      p.catatan
    FROM peminjaman AS p
    INNER JOIN users AS u_pinjam
      ON p.id_user = u_pinjam.id_user
    INNER JOIN barang AS b
      ON p.id_barang = b.id_barang
    LEFT JOIN users AS u_petugas
      ON p.id_petugas = u_petugas.id_user
";

$params = [];
if (in_array($filterStatus, $allowedStatus, true)) {
    $sql .= " WHERE p.status = :status";
    $params['status'] = $filterStatus;
}
$sql .= " ORDER BY FIELD(p.status, 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'), p.id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<style>
  .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
  .chip {
    text-decoration: none; padding: 6px 12px; border-radius: 999px; font-size: 12px;
    font-weight: 600; border: 1px solid #CBD5E1; color: #334155; background: #FFFFFF;
  }
  .chip.active { background: #2563EB; color: #FFFFFF; border-color: #2563EB; }
  .btn {
    padding: 6px 10px; border: none; border-radius: 7px; font-size: 12px;
    font-weight: 600; cursor: pointer;
  }
  .btn-approve { background: #2563EB; color: #FFFFFF; }
  .btn-approve:hover { background: #1D4ED8; }
  .btn-reject { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
  .btn-reject:hover { background: #FEE2E2; }
  .aksi-group { display: flex; flex-direction: column; gap: 6px; min-width: 170px; }
  .aksi-row { display: flex; gap: 6px; align-items: center; }
  .catatan-input {
    width: 100%; padding: 5px 8px; border: 1px solid #CBD5E1;
    border-radius: 6px; font-size: 12px;
  }
</style>

<div class="page-head">
  <h1>Persetujuan Peminjaman</h1>
  <p>Tinjau pengajuan peminjaman barang, lalu setujui (stok berkurang otomatis) atau tolak pengajuan.</p>
</div>

<div class="card">
  <div class="filter-bar">
    <a href="peminjaman.php" class="chip <?= $filterStatus === '' ? 'active' : '' ?>">Semua</a>
    <?php foreach ($allowedStatus as $stOpt): ?>
      <a href="peminjaman.php?status=<?= urlencode($stOpt) ?>" class="chip <?= $filterStatus === $stOpt ? 'active' : '' ?>">
        <?= ucfirst($stOpt) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Peminjam</th>
          <th>Barang</th>
          <th>Jml</th>
          <th>Stok</th>
          <th>Pinjam s/d Kembali</th>
          <th>Petugas</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="9" style="text-align:center;color:#64748B;">Tidak ada data peminjaman.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php $st = htmlspecialchars($r['status']); ?>
            <tr>
              <td>#<?= (int) $r['id_peminjaman'] ?></td>
              <td><?= htmlspecialchars($r['nama_peminjam']) ?></td>
              <td>
                <strong><?= htmlspecialchars($r['nama_barang']) ?></strong><br>
                <span style="font-size:11px;color:#64748B;">Barcode: <?= htmlspecialchars($r['barcode'] ?? $r['kode_barang']) ?></span>
              </td>
              <td><?= (int) $r['jumlah'] ?></td>
              <td><?= (int) $r['stok_sekarang'] ?></td>
              <td>
                <?= htmlspecialchars($r['tgl_pinjam']) ?><br>
                <span style="font-size:11px;color:#64748B;">s/d <?= htmlspecialchars($r['tgl_kembali_rencana']) ?></span>
              </td>
              <td><?= htmlspecialchars($r['nama_petugas'] ?? '-') ?></td>
              <td>
                <span class="badge-status st-<?= $st ?>"><?= $st ?></span>
                <?php if (!empty($r['catatan'])): ?>
                  <div style="font-size:11px;color:#64748B;margin-top:4px;"><?= htmlspecialchars($r['catatan']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($r['status'] === 'menunggu'): ?>
                  <div class="aksi-group">
                    <form action="actions/approval_proses.php" method="POST" class="aksi-row">
                      <input type="hidden" name="id_peminjaman" value="<?= (int) $r['id_peminjaman'] ?>">
                      <input type="hidden" name="aksi" value="setujui">
                      <button type="submit" class="btn btn-approve" style="width:100%;">Setujui</button>
                    </form>
                    <form action="actions/approval_proses.php" method="POST" class="aksi-row">
                      <input type="hidden" name="id_peminjaman" value="<?= (int) $r['id_peminjaman'] ?>">
                      <input type="hidden" name="aksi" value="tolak">
                      <input type="text" name="catatan" class="catatan-input" placeholder="Alasan tolak...">
                      <button type="submit" class="btn btn-reject">Tolak</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span style="color:#94A3B8;font-size:12px;">Selesai</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>