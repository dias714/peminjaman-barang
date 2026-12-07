<?php
// katalog.php
$pageTitle = 'Katalog & Ajukan';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';

$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT
      v.id_barang,
      v.kode_barang,
      v.barcode,
      v.nama_barang,
      v.nama_kategori,
      v.kondisi,
      v.stok_tersedia,
      v.sedang_dipinjam,
      v.total_aset
    FROM v_inventaris_barang AS v
";

$params = [];
if ($q !== '') {
    $sql .= " WHERE v.barcode LIKE :q OR v.kode_barang LIKE :q OR v.nama_barang LIKE :q OR v.nama_kategori LIKE :q";
    $params['q'] = '%' . $q . '%';
}
$sql .= " ORDER BY v.id_barang ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$katalog = $stmt->fetchAll();

function katalog_item_image(string $kodeBarang): ?string
{
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', strtoupper($kodeBarang));
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel = 'assets/img/barang/' . $safe . '.' . $ext;
        if (is_file(__DIR__ . '/' . $rel)) {
            return $rel . '?v=' . filemtime(__DIR__ . '/' . $rel);
        }
    }
    return null;
}

$today = date('Y-m-d');
$defaultReturn = date('Y-m-d', strtotime('+3 days'));
?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>
  .form-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
    gap: 12px; align-items: end;
  }
  .field label {
    display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 5px;
  }
  .field input, .field select {
    width: 100%; padding: 9px 11px; border: 1px solid #CBD5E1; border-radius: 8px;
    font-size: 13px; background: #FFFFFF;
  }
  .btn {
    padding: 9px 14px; border: none; border-radius: 8px; font-size: 13px;
    font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block;
  }
  .btn-primary { background: #2563EB; color: #FFFFFF; }
  .btn-primary:hover { background: #1D4ED8; }
  .btn-secondary { background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; }
  .btn-secondary:hover { background: #DBEAFE; }
  .btn-sm { padding: 6px 10px; font-size: 12px; }
  .code-tag {
    font-family: monospace; background: #F1F5F9; border: 1px solid #E2E8F0;
    padding: 2px 7px; border-radius: 6px; font-size: 12px; color: #0F172A;
  }
  .toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .toolbar input {
    padding: 8px 11px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px; min-width: 240px;
  }
  .katalog-table td, .katalog-table th { vertical-align: middle; }
  .katalog-thumb {
    width: 56px; height: 56px; border-radius: 9px; border: 1px solid #E2E8F0;
    background: #F8FAFC; display: flex; align-items: center; justify-content: center;
    overflow: hidden; flex-shrink: 0;
  }
  .katalog-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .katalog-placeholder {
    font-size: 10px; font-weight: 700; color: #64748B; text-align: center;
    padding: 3px; line-height: 1.2;
  }
  .barcode-box {
    background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px;
    padding: 4px 6px; display: inline-block;
  }
  .barcode-box svg { display: block; max-width: 140px; height: auto; }
  .stok-pill {
    display: inline-block; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;
    padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 700;
  }
</style>

<div class="page-head">
  <h1>Katalog Barang &amp; Pengajuan Peminjaman</h1>
  <p>Cari atau scan barcode barang, lalu ajukan peminjaman (maksimal 3 peminjaman aktif per akun).</p>
</div>

<div class="card" style="margin-bottom:20px;">
  <h2 style="margin:0 0 12px;font-size:16px;">Form Ajukan Peminjaman</h2>
  <form action="actions/ajukan_proses.php" method="POST" class="form-grid" id="form-ajukan">
    <div class="field">
      <label for="scan_barcode">Scan / Ketik Barcode</label>
      <input type="text" id="scan_barcode" placeholder="Contoh: BRG-001" autocomplete="off">
    </div>
    <div class="field">
      <label for="id_barang">Pilih Barang</label>
      <select name="id_barang" id="id_barang" required>
        <option value="">-- Pilih Barang --</option>
        <?php foreach ($katalog as $item): ?>
          <?php $bcVal = (string) ($item['barcode'] ?? $item['kode_barang']); ?>
          <option
            value="<?= (int) $item['id_barang'] ?>"
            data-barcode="<?= htmlspecialchars(strtoupper($bcVal)) ?>"
            data-kode="<?= htmlspecialchars(strtoupper($item['kode_barang'])) ?>"
            data-stok="<?= (int) $item['stok_tersedia'] ?>"
          >
            <?= htmlspecialchars($item['nama_barang']) ?> (Tersedia: <?= (int) $item['stok_tersedia'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="jumlah">Jumlah Pinjam</label>
      <input type="number" name="jumlah" id="jumlah" min="1" value="1" required>
    </div>
    <div class="field">
      <label for="tgl_pinjam">Tanggal Pinjam</label>
      <input type="date" name="tgl_pinjam" id="tgl_pinjam" value="<?= htmlspecialchars($today) ?>" required>
    </div>
    <div class="field">
      <label for="tgl_kembali_rencana">Rencana Kembali</label>
      <input type="date" name="tgl_kembali_rencana" id="tgl_kembali_rencana" value="<?= htmlspecialchars($defaultReturn) ?>" required>
    </div>
    <div class="field">
      <button type="submit" class="btn btn-primary" style="width:100%;">Ajukan Pinjaman</button>
    </div>
  </form>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <h2 style="margin:0;font-size:16px;">Daftar Katalog &amp; Barcode</h2>
    <form method="GET" class="toolbar">
      <input
        type="text"
        name="q"
        value="<?= htmlspecialchars($q) ?>"
        placeholder="Cari berdasarkan barcode, kode barang, nama barang, atau kategori..."
      >
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="katalog.php" class="btn btn-secondary btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div style="overflow-x:auto;">
    <table class="katalog-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Foto</th>
          <th>Nama Barang</th>
          <th>Kategori</th>
          <th>Kondisi</th>
          <th>Barcode</th>
          <th>Tersedia</th>
          <th>Dipinjam</th>
          <th>Total Aset</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($katalog)): ?>
          <tr><td colspan="10" style="text-align:center;color:#64748B;">Barang tidak ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($katalog as $item): ?>
            <?php
              $bcVal = (string) ($item['barcode'] ?? $item['kode_barang']);
              $imgUrl = katalog_item_image($item['kode_barang']);
              $tersedia = (int) $item['stok_tersedia'];
            ?>
            <tr>
              <td><span class="code-tag"><?= htmlspecialchars($item['kode_barang']) ?></span></td>
              <td>
                <div class="katalog-thumb">
                  <?php if ($imgUrl): ?>
                    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($item['nama_barang']) ?>">
                  <?php else: ?>
                    <div class="katalog-placeholder"><?= htmlspecialchars($item['kode_barang']) ?><br>No Photo</div>
                  <?php endif; ?>
                </div>
              </td>
              <td><strong><?= htmlspecialchars($item['nama_barang']) ?></strong></td>
              <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
              <td><?= htmlspecialchars($item['kondisi']) ?></td>
              <td>
                <div class="barcode-box">
                  <svg class="katalog-bc" data-value="<?= htmlspecialchars($bcVal) ?>"></svg>
                </div>
              </td>
              <td><span class="stok-pill"><?= $tersedia ?></span></td>
              <td><?= (int) $item['sedang_dipinjam'] ?></td>
              <td><strong><?= (int) $item['total_aset'] ?></strong></td>
              <td>
                <?php if ($tersedia > 0): ?>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm btn-pilih-barang"
                    data-id="<?= (int) $item['id_barang'] ?>"
                    data-barcode="<?= htmlspecialchars($bcVal) ?>"
                  >
                    Pilih
                  </button>
                <?php else: ?>
                  <span style="font-size:12px;color:#94A3B8;">Habis</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  document.querySelectorAll('.katalog-bc').forEach(function (el) {
    const val = el.getAttribute('data-value');
    if (val && typeof JsBarcode !== 'undefined') {
      JsBarcode(el, val, {
        format: 'CODE128',
        width: 1.4,
        height: 32,
        displayValue: true,
        fontSize: 11,
        margin: 2
      });
    }
  });

  const scanInput = document.getElementById('scan_barcode');
  const selectBarang = document.getElementById('id_barang');
  const jumlahInput = document.getElementById('jumlah');

  function syncByBarcode(rawCode) {
    const target = rawCode.trim().toUpperCase();
    if (!target) return;
    for (let i = 0; i < selectBarang.options.length; i++) {
      const opt = selectBarang.options[i];
      const bc = (opt.getAttribute('data-barcode') || '').toUpperCase();
      const kd = (opt.getAttribute('data-kode') || '').toUpperCase();
      if (bc === target || kd === target) {
        selectBarang.value = opt.value;
        const maxStok = parseInt(opt.getAttribute('data-stok') || '1', 10);
        if (maxStok > 0) {
          jumlahInput.max = String(maxStok);
          if (parseInt(jumlahInput.value || '1', 10) > maxStok) {
            jumlahInput.value = '1';
          }
        }
        break;
      }
    }
  }

  if (scanInput) {
    scanInput.addEventListener('input', function () {
      syncByBarcode(this.value);
    });
    scanInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        syncByBarcode(this.value);
        jumlahInput.focus();
      }
    });
  }

  document.querySelectorAll('.btn-pilih-barang').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = this.getAttribute('data-id');
      const bc = this.getAttribute('data-barcode') || '';
      selectBarang.value = id;
      if (scanInput) scanInput.value = bc;
      syncByBarcode(bc);
      window.scrollTo({ top: 0, behavior: 'smooth' });
      jumlahInput.focus();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>