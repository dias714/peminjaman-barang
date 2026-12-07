<?php
// inventaris.php
$pageTitle = 'Inventaris & Barcode';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/layout_top.php';
require_role(['admin', 'petugas']);

$q = trim($_GET['q'] ?? '');

$kategoris = $pdo->query("
    SELECT id_kategori, nama_kategori
      FROM kategori
     ORDER BY nama_kategori ASC
")->fetchAll();

$sql = "
    SELECT
      v.id_barang,
      v.kode_barang,
      v.barcode,
      v.nama_barang,
      v.nama_kategori,
      b.id_kategori,
      v.kondisi,
      v.stok_tersedia,
      v.sedang_dipinjam,
      v.total_aset,
      b.keterangan
    FROM v_inventaris_barang AS v
    INNER JOIN barang AS b
      ON v.id_barang = b.id_barang
";

$params = [];
if ($q !== '') {
    $sql .= " WHERE v.barcode LIKE :q OR v.kode_barang LIKE :q OR v.nama_barang LIKE :q OR v.nama_kategori LIKE :q";
    $params['q'] = '%' . $q . '%';
}
$sql .= " ORDER BY v.id_barang ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inventaris = $stmt->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    foreach ($inventaris as $row) {
        if ((int) $row['id_barang'] === $editId) {
            $editItem = $row;
            break;
        }
    }
}

function get_item_image_url(string $kodeBarang): ?string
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

/**
 * Menghasilkan daftar kode unit unik berdasarkan kode barang/barcode dan jumlah unit.
 * Contoh: BRG-001 dengan 3 unit -> BRG-001-01, BRG-001-02, BRG-001-03
 */
function build_unit_codes(string $baseCode, int $qty): array
{
    $base = strtoupper(trim($baseCode));
    $count = max(1, $qty);
    $padLen = max(2, strlen((string) $count));
    $codes = [];
    for ($i = 1; $i <= $count; $i++) {
        $codes[] = $base . '-' . str_pad((string) $i, $padLen, '0', STR_PAD_LEFT);
    }
    return $codes;
}
?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>
  .form-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 12px; align-items: end;
  }
  .field label {
    display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 5px;
  }
  .field select, .field input[type="text"], .field input[type="number"], .field input[type="file"] {
    width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px;
    font-size: 13px; background: #FFFFFF;
  }
  .btn {
    padding: 8px 14px; border: none; border-radius: 8px; font-size: 13px;
    font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex;
    align-items: center; justify-content: center; gap: 6px;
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
  .unit-list {
    display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; max-width: 300px;
  }
  .unit-chip {
    font-family: monospace; font-size: 11px; background: #EFF6FF; color: #1E40AF;
    border: 1px solid #BFDBFE; padding: 1px 6px; border-radius: 5px;
  }
  .unit-more {
    font-size: 11px; color: #64748B; padding: 1px 4px;
  }
  .toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .toolbar input {
    padding: 8px 11px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px; min-width: 220px;
  }
  .inv-table td, .inv-table th { vertical-align: middle; }
  .item-thumb {
    width: 68px; height: 68px; border-radius: 10px; border: 1px solid #E2E8F0;
    background: #F8FAFC; display: flex; align-items: center; justify-content: center;
    overflow: hidden; flex-shrink: 0;
  }
  .item-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .item-placeholder {
    font-size: 10px; font-weight: 700; color: #64748B; text-align: center;
    padding: 4px; line-height: 1.25;
  }
  .item-meta { display: flex; flex-direction: column; gap: 3px; }
  .item-sub { font-size: 12px; color: #64748B; }
  .stok-grid {
    display: flex; gap: 6px; flex-wrap: wrap; font-size: 12px;
  }
  .stok-chip {
    background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px;
    padding: 3px 7px; color: #334155; white-space: nowrap;
  }
  .stok-chip strong { color: #0F172A; }
  .barcode-box {
    background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px;
    padding: 4px 6px; display: inline-block; text-align: center;
  }
  .barcode-box svg { display: block; max-width: 145px; height: auto; }
  .aksi-cell { display: flex; gap: 6px; flex-wrap: wrap; }
</style>

<div class="page-head">
  <h1>Inventaris Barang &amp; Barcode</h1>
  <p>Setiap unit stok pada barang yang sama diberi kode unit unik (misalnya <code>BRG-001-01</code>, <code>BRG-001-02</code>) dan label barcode terpisah.</p>
</div>

<?php if ($editItem): ?>
  <?php $editImg = get_item_image_url($editItem['kode_barang']); ?>
  <div class="card" style="margin-bottom:20px;border-color:#93C5FD;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="item-thumb">
          <?php if ($editImg): ?>
            <img src="<?= htmlspecialchars($editImg) ?>" alt="<?= htmlspecialchars($editItem['nama_barang']) ?>">
          <?php else: ?>
            <div class="item-placeholder">Belum Ada Foto</div>
          <?php endif; ?>
        </div>
        <div>
          <h2 style="margin:0;font-size:16px;">Edit Barang: <?= htmlspecialchars($editItem['kode_barang']) ?></h2>
          <span class="item-sub"><?= htmlspecialchars($editItem['nama_barang']) ?></span>
        </div>
      </div>
      <a href="inventaris.php" class="btn btn-secondary btn-sm">Batal Edit</a>
    </div>

    <form action="actions/barang_proses.php" method="POST" enctype="multipart/form-data" class="form-grid">
      <input type="hidden" name="aksi" value="update">
      <input type="hidden" name="id_barang" value="<?= (int) $editItem['id_barang'] ?>">

      <div class="field">
        <label>Kategori</label>
        <select name="id_kategori" required>
          <?php foreach ($kategoris as $kat): ?>
            <option value="<?= (int) $kat['id_kategori'] ?>" <?= (int) $kat['id_kategori'] === (int) $editItem['id_kategori'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($kat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Kode Induk / Barcode</label>
        <input type="text" name="barcode" value="<?= htmlspecialchars((string) ($editItem['barcode'] ?? $editItem['kode_barang'])) ?>">
      </div>
      <div class="field">
        <label>Nama Barang</label>
        <input type="text" name="nama_barang" value="<?= htmlspecialchars($editItem['nama_barang']) ?>" required>
      </div>
      <div class="field">
        <label>Stok Tersedia</label>
        <input type="number" name="stok" min="0" value="<?= (int) $editItem['stok_tersedia'] ?>" required>
      </div>
      <div class="field">
        <label>Kondisi</label>
        <select name="kondisi" required>
          <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kond): ?>
            <option value="<?= $kond ?>" <?= $editItem['kondisi'] === $kond ? 'selected' : '' ?>><?= $kond ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Foto Barang (Opsional)</label>
        <input type="file" name="foto_barang" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="field">
        <label>Keterangan</label>
        <input type="text" name="keterangan" value="<?= htmlspecialchars((string) ($editItem['keterangan'] ?? '')) ?>">
      </div>
      <div class="field">
        <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Perubahan</button>
      </div>
    </form>
  </div>
<?php else: ?>
  <div class="card" style="margin-bottom:20px;">
    <h2 style="margin:0 0 12px;font-size:16px;">Tambah Barang Baru</h2>
    <form action="actions/barang_proses.php" method="POST" enctype="multipart/form-data" class="form-grid">
      <input type="hidden" name="aksi" value="tambah">

      <div class="field">
        <label for="kode_barang">Kode Barang</label>
        <input type="text" id="kode_barang" name="kode_barang" placeholder="Contoh: BRG-011" required>
      </div>
      <div class="field">
        <label for="barcode">Barcode Induk (Opsional)</label>
        <input type="text" id="barcode" name="barcode" placeholder="Kosongkan = ikut kode">
      </div>
      <div class="field">
        <label for="id_kategori">Kategori</label>
        <select id="id_kategori" name="id_kategori" required>
          <option value="">-- Pilih --</option>
          <?php foreach ($kategoris as $kat): ?>
            <option value="<?= (int) $kat['id_kategori'] ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="nama_barang">Nama Barang</label>
        <input type="text" id="nama_barang" name="nama_barang" placeholder="Nama barang" required>
      </div>
      <div class="field">
        <label for="stok">Jumlah Stok Awal</label>
        <input type="number" id="stok" name="stok" min="0" value="5" required>
      </div>
      <div class="field">
        <label for="kondisi">Kondisi</label>
        <select id="kondisi" name="kondisi" required>
          <option value="baik">baik</option>
          <option value="rusak ringan">rusak ringan</option>
          <option value="rusak berat">rusak berat</option>
        </select>
      </div>
      <div class="field">
        <label for="foto_barang">Foto Barang (Opsional)</label>
        <input type="file" id="foto_barang" name="foto_barang" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="field">
        <button type="submit" class="btn btn-primary" style="width:100%;">Tambah Barang</button>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <h2 style="margin:0;font-size:16px;">Rekap Inventaris, Kode Per Unit &amp; Barcode</h2>
    <form method="GET" class="toolbar">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari barcode, kode, nama, kategori...">
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="inventaris.php" class="btn btn-secondary btn-sm">Reset</a>
      <?php endif; ?>
      <button type="button" class="btn btn-secondary btn-sm" id="btn-print-all">Cetak Semua Label Unit</button>
    </form>
  </div>

  <div style="overflow-x:auto;">
    <table class="inv-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Foto</th>
          <th>Informasi &amp; Kode Unit</th>
          <th>Stok &amp; Kondisi</th>
          <th>Barcode Unit #1</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($inventaris)): ?>
          <tr><td colspan="6" style="text-align:center;color:#64748B;">Data inventaris tidak ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($inventaris as $row): ?>
            <?php
              $baseCode = (string) ($row['barcode'] ?? $row['kode_barang']);
              $imgUrl = get_item_image_url($row['kode_barang']);
              $totalAset = (int) $row['total_aset'];
              $unitCount = max(1, $totalAset);
              $unitCodes = build_unit_codes($baseCode, $unitCount);
              $firstUnitCode = $unitCodes[0];
              $previewLimit = 6;
              $previewCodes = array_slice($unitCodes, 0, $previewLimit);
              $sisaUnit = count($unitCodes) - count($previewCodes);
            ?>
            <tr>
              <td>#<?= (int) $row['id_barang'] ?></td>
              <td>
                <div class="item-thumb">
                  <?php if ($imgUrl): ?>
                    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($row['nama_barang']) ?>">
                  <?php else: ?>
                    <div class="item-placeholder"><?= htmlspecialchars($row['kode_barang']) ?><br>Tanpa Foto</div>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div class="item-meta">
                  <div>
                    <span class="code-tag"><?= htmlspecialchars($row['kode_barang']) ?></span>
                    <strong style="margin-left:4px;font-size:14px;"><?= htmlspecialchars($row['nama_barang']) ?></strong>
                  </div>
                  <div class="item-sub">Kategori: <?= htmlspecialchars($row['nama_kategori']) ?></div>
                  <div class="unit-list" title="<?= htmlspecialchars(implode(', ', $unitCodes)) ?>">
                    <?php foreach ($previewCodes as $uc): ?>
                      <span class="unit-chip"><?= htmlspecialchars($uc) ?></span>
                    <?php endforeach; ?>
                    <?php if ($sisaUnit > 0): ?>
                      <span class="unit-more">+<?= $sisaUnit ?> unit lagi</span>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td>
                <div class="stok-grid">
                  <span class="stok-chip">Tersedia: <strong><?= (int) $row['stok_tersedia'] ?></strong></span>
                  <span class="stok-chip">Dipinjam: <strong><?= (int) $row['sedang_dipinjam'] ?></strong></span>
                  <span class="stok-chip">Total: <strong><?= $totalAset ?></strong></span>
                  <span class="stok-chip">Kondisi: <strong><?= htmlspecialchars($row['kondisi']) ?></strong></span>
                </div>
              </td>
              <td>
                <div class="barcode-box">
                  <svg class="barcode-svg" data-value="<?= htmlspecialchars($firstUnitCode) ?>"></svg>
                </div>
              </td>
              <td>
                <div class="aksi-cell">
                  <a href="inventaris.php?edit=<?= (int) $row['id_barang'] ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <button
                    type="button"
                    class="btn btn-primary btn-sm btn-print-one"
                    data-codes="<?= htmlspecialchars(json_encode($unitCodes)) ?>"
                    data-name="<?= htmlspecialchars($row['nama_barang']) ?>"
                  >
                    Cetak (<?= $unitCount ?>)
                  </button>
                </div>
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
  document.querySelectorAll('.barcode-svg').forEach(function (el) {
    const val = el.getAttribute('data-value');
    if (val && typeof JsBarcode !== 'undefined') {
      JsBarcode(el, val, {
        format: 'CODE128',
        width: 1.5,
        height: 34,
        displayValue: true,
        fontSize: 11,
        margin: 2
      });
    }
  });

  function expandUnitLabels(codes, name) {
    const list = Array.isArray(codes) ? codes : [];
    const total = list.length;
    return list.map(function (code, idx) {
      return {
        code: code,
        name: total > 1 ? `${name} (${idx + 1}/${total})` : name
      };
    });
  }

  function openPrintWindow(items) {
    const win = window.open('', '_blank', 'width=820,height=640');
    if (!win) {
      alert('Izinkan pop-up pada browser untuk mencetak label barcode.');
      return;
    }

    const cardsHtml = items.map(function (it, idx) {
      return `
        <div class="label-card">
          <div class="item-name">${it.name}</div>
          <svg id="print_bc_${idx}"></svg>
        </div>
      `;
    }).join('');

    win.document.write(`
      <!DOCTYPE html>
      <html>
      <head>
        <title>Cetak Label Barcode Unit (${items.length} Label)</title>
        <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>
        <style>
          body { font-family: Arial, sans-serif; padding: 14px; margin: 0; }
          .info { font-size: 12px; color: #334155; margin-bottom: 12px; }
          .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
          .label-card {
            border: 1px dashed #64748B; border-radius: 8px; padding: 8px;
            text-align: center; page-break-inside: avoid; break-inside: avoid;
          }
          .item-name { font-size: 11px; font-weight: bold; margin-bottom: 4px; }
          svg { max-width: 100%; height: auto; }
          @media print { .info { display: none; } }
        </style>
      </head>
      <body>
        <div class="info">Total label unit dicetak: <strong>${items.length} label</strong></div>
        <div class="grid">${cardsHtml}</div>
        <script>
          const items = ${JSON.stringify(items)};
          items.forEach(function (it, idx) {
            JsBarcode('#print_bc_' + idx, it.code, {
              format: 'CODE128',
              width: 1.5,
              height: 40,
              displayValue: true,
              fontSize: 12,
              margin: 2
            });
          });
          window.onload = function () {
            setTimeout(function () { window.print(); }, 200);
          };
        <\/script>
      </body>
      </html>
    `);
    win.document.close();
  }

  document.querySelectorAll('.btn-print-one').forEach(function (btn) {
    btn.addEventListener('click', function () {
      let codes = [];
      try {
        codes = JSON.parse(this.getAttribute('data-codes') || '[]');
      } catch (e) {
        codes = [];
      }
      openPrintWindow(expandUnitLabels(codes, this.getAttribute('data-name') || ''));
    });
  });

  const printAllBtn = document.getElementById('btn-print-all');
  if (printAllBtn) {
    printAllBtn.addEventListener('click', function () {
      const all = [];
      document.querySelectorAll('.btn-print-one').forEach(function (btn) {
        let codes = [];
        try {
          codes = JSON.parse(btn.getAttribute('data-codes') || '[]');
        } catch (e) {
          codes = [];
        }
        all.push(...expandUnitLabels(codes, btn.getAttribute('data-name') || ''));
      });
      if (all.length > 0) openPrintWindow(all);
    });
  }
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>