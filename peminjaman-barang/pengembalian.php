<?php
// pengembalian.php
$pageTitle = 'Pengembalian Barang';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';
require_role(['admin', 'petugas']);

$filterBarcode = trim($_GET['barcode'] ?? '');

$sqlAktif = "
    SELECT
      p.id_peminjaman,
      u.nama_lengkap AS nama_peminjam,
      b.kode_barang,
      b.barcode,
      b.nama_barang,
      p.jumlah,
      p.tgl_pinjam,
      p.tgl_kembali_rencana
    FROM peminjaman AS p
    INNER JOIN users AS u
      ON p.id_user = u.id_user
    INNER JOIN barang AS b
      ON p.id_barang = b.id_barang
    WHERE p.status = 'disetujui'
";

$paramsAktif = [];
if ($filterBarcode !== '') {
    $sqlAktif .= " AND (b.barcode LIKE :bc OR b.kode_barang LIKE :bc OR b.nama_barang LIKE :bc)";
    $paramsAktif['bc'] = '%' . $filterBarcode . '%';
}
$sqlAktif .= " ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman ASC";

$stmtAktif = $pdo->prepare($sqlAktif);
$stmtAktif->execute($paramsAktif);
$pinjamanAktif = $stmtAktif->fetchAll();

// Riwayat pengembalian terbaru
$riwayatKembali = $pdo->query("
    SELECT
      pg.id_pengembalian,
      pg.id_peminjaman,
      u_pinjam.nama_lengkap AS nama_peminjam,
      b.kode_barang,
      b.barcode,
      b.nama_barang,
      p.jumlah,
      p.tgl_kembali_rencana,
      pg.tgl_kembali,
      pg.kondisi_kembali,
      pg.hari_terlambat,
      pg.denda,
      u_petugas.nama_lengkap AS nama_petugas
    FROM pengembalian AS pg
    INNER JOIN peminjaman AS p
      ON pg.id_peminjaman = p.id_peminjaman
    INNER JOIN users AS u_pinjam
      ON p.id_user = u_pinjam.id_user
    INNER JOIN barang AS b
      ON p.id_barang = b.id_barang
    INNER JOIN users AS u_petugas
      ON pg.id_petugas = u_petugas.id_user
    ORDER BY pg.id_pengembalian DESC
    LIMIT 15
")->fetchAll();

$today = date('Y-m-d');
?>

<style>
  .form-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px; align-items: end;
  }
  .field label {
    display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 5px;
  }
  .field select, .field input {
    width: 100%; padding: 9px 11px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px;
  }
  .btn {
    padding: 9px 14px; border: none; border-radius: 8px; font-size: 13px;
    font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block;
  }
  .btn-primary { background: #2563EB; color: #FFFFFF; }
  .btn-primary:hover { background: #1D4ED8; }
  .btn-secondary { background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; }
  .btn-sm { padding: 6px 10px; font-size: 12px; }
  .code-tag {
    font-family: monospace; background: #F1F5F9; border: 1px solid #E2E8F0;
    padding: 2px 7px; border-radius: 6px; font-size: 12px; color: #0F172A;
  }
  .late-pill {
    display: inline-block; background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA;
    padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
  }
  .ontime-pill {
    display: inline-block; background: #F0FDF4; color: #166534; border: 1px solid #BBF7D0;
    padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
  }
</style>

<div class="page-head">
  <h1>Pengembalian Barang &amp; Denda</h1>
  <p>Proses pengembalian peminjaman berstatus <code>disetujui</code>. Keterlambatan dan denda dihitung otomatis oleh database.</p>
</div>

<div class="card" style="margin-bottom:20px;">
  <h2 style="margin:0 0 12px;font-size:16px;">Form Proses Pengembalian</h2>
  <form action="actions/kembali_proses.php" method="POST" class="form-grid">
    <div class="field">
      <label for="id_peminjaman">Pilih Peminjaman Aktif</label>
      <select name="id_peminjaman" id="id_peminjaman" required>
        <option value="">-- Pilih Peminjaman --</option>
        <?php foreach ($pinjamanAktif as $pa): ?>
          <?php $bc = $pa['barcode'] ?? $pa['kode_barang']; ?>
          <option value="<?= (int) $pa['id_peminjaman'] ?>" data-barcode="<?= htmlspecialchars(strtoupper($bc)) ?>">
            #<?= (int) $pa['id_peminjaman'] ?> — <?= htmlspecialchars($pa['nama_peminjam']) ?> | <?= htmlspecialchars($pa['nama_barang']) ?> (<?= (int) $pa['jumlah'] ?> unit, <?= htmlspecialchars($bc) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="tgl_kembali">Tanggal Kembali</label>
      <input type="date" name="tgl_kembali" id="tgl_kembali" value="<?= htmlspecialchars($today) ?>" required>
    </div>
    <div class="field">
      <label for="kondisi_kembali">Kondisi Barang Kembali</label>
      <select name="kondisi_kembali" id="kondisi_kembali" required>
        <option value="baik">baik</option>
        <option value="rusak ringan">rusak ringan</option>
        <option value="rusak berat">rusak berat</option>
      </select>
    </div>
    <div class="field">
      <button type="submit" class="btn btn-primary" style="width:100%;">Proses Pengembalian</button>
    </div>
  </form>
</div>

<div class="card" style="margin-bottom:20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
    <h2 style="margin:0;font-size:16px;">Daftar Peminjaman Sedang Berjalan (Status: Disetujui)</h2>
    <form method="GET" style="display:flex;gap:8px;align-items:center;">
      <input
        type="text"
        name="barcode"
        value="<?= htmlspecialchars($filterBarcode) ?>"
        placeholder="Scan / cari barcode..."
        style="padding:7px 10px;border:1px solid #CBD5E1;border-radius:8px;font-size:12px;"
      >
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($filterBarcode !== ''): ?>
        <a href="pengembalian.php" class="btn btn-secondary btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>ID Pinjam</th>
          <th>Barcode</th>
          <th>Peminjam</th>
          <th>Barang</th>
          <th>Jumlah</th>
          <th>Tgl Pinjam</th>
          <th>Rencana Kembali</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pinjamanAktif)): ?>
          <tr><td colspan="8" style="text-align:center;color:#64748B;">Tidak ada peminjaman berstatus disetujui.</td></tr>
        <?php else: ?>
          <?php foreach ($pinjamanAktif as $pa): ?>
            <?php $bc = $pa['barcode'] ?? $pa['kode_barang']; ?>
            <tr>
              <td>#<?= (int) $pa['id_peminjaman'] ?></td>
              <td><span class="code-tag"><?= htmlspecialchars($bc) ?></span></td>
              <td><?= htmlspecialchars($pa['nama_peminjam']) ?></td>
              <td><strong><?= htmlspecialchars($pa['nama_barang']) ?></strong></td>
              <td><?= (int) $pa['jumlah'] ?></td>
              <td><?= htmlspecialchars($pa['tgl_pinjam']) ?></td>
              <td><?= htmlspecialchars($pa['tgl_kembali_rencana']) ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-secondary btn-sm pilih-pinjam-btn"
                  data-id="<?= (int) $pa['id_peminjaman'] ?>"
                >
                  Pilih
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h2 style="margin:0 0 12px;font-size:16px;">Riwayat Pengembalian &amp; Denda</h2>
  <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>ID Kembali</th>
          <th>ID Pinjam</th>
          <th>Barcode</th>
          <th>Peminjam</th>
          <th>Barang</th>
          <th>Tgl Kembali</th>
          <th>Kondisi</th>
          <th>Keterlambatan</th>
          <th>Denda</th>
          <th>Petugas</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($riwayatKembali)): ?>
          <tr><td colspan="10" style="text-align:center;color:#64748B;">Belum ada data pengembalian.</td></tr>
        <?php else: ?>
          <?php foreach ($riwayatKembali as $rk): ?>
            <?php $terlambat = (int) $rk['hari_terlambat']; ?>
            <tr>
              <td>#<?= (int) $rk['id_pengembalian'] ?></td>
              <td>#<?= (int) $rk['id_peminjaman'] ?></td>
              <td><span class="code-tag"><?= htmlspecialchars($rk['barcode'] ?? $rk['kode_barang']) ?></span></td>
              <td><?= htmlspecialchars($rk['nama_peminjam']) ?></td>
              <td><?= htmlspecialchars($rk['nama_barang']) ?> (<?= (int) $rk['jumlah'] ?>)</td>
              <td><?= htmlspecialchars($rk['tgl_kembali']) ?></td>
              <td><?= htmlspecialchars($rk['kondisi_kembali']) ?></td>
              <td>
                <?php if ($terlambat > 0): ?>
                  <span class="late-pill">Terlambat <?= $terlambat ?> hari</span>
                <?php else: ?>
                  <span class="ontime-pill">Tepat waktu</span>
                <?php endif; ?>
              </td>
              <td><strong>Rp <?= number_format((float) $rk['denda'], 0, ',', '.') ?></strong></td>
              <td><?= htmlspecialchars($rk['nama_petugas']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  const selectPinjam = document.getElementById('id_peminjaman');
  document.querySelectorAll('.pilih-pinjam-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      selectPinjam.value = this.getAttribute('data-id');
      window.scrollTo({ top: 0, behavior: 'smooth' });
      document.getElementById('tgl_kembali').focus();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>