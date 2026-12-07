<?php
// includes/layout_top.php
require_once __DIR__ . '/auth.php';
require_login();

$user = current_user();
$role = $user['role'] ?? 'peminjam';
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Aplikasi Peminjaman Barang';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Peminjaman Barang</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
    body { margin: 0; background: #F8FAFC; color: #0F172A; }
    .topbar {
      background: #FFFFFF; border-bottom: 1px solid #E2E8F0;
      padding: 0 24px; min-height: 62px; display: flex; align-items: center;
      justify-content: space-between; gap: 16px; flex-wrap: wrap;
      position: sticky; top: 0; z-index: 10;
    }
    .brand {
      display: flex; align-items: center; gap: 10px;
      font-weight: 700; font-size: 16px; color: #2563EB; text-decoration: none;
    }
    .brand-dot { width: 10px; height: 10px; border-radius: 50%; background: #38BDF8; }
    .nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .nav a {
      text-decoration: none; color: #475569; font-size: 13px; font-weight: 600;
      padding: 7px 12px; border-radius: 8px; transition: 0.15s;
    }
    .nav a:hover { background: #EFF6FF; color: #2563EB; }
    .nav a.active { background: #2563EB; color: #FFFFFF; }
    .user-area { display: flex; align-items: center; gap: 10px; font-size: 13px; }
    .role-pill {
      background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE;
      padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase;
    }
    .btn-logout {
      text-decoration: none; color: #B91C1C; background: #FEF2F2;
      border: 1px solid #FECACA; padding: 6px 11px; border-radius: 8px; font-weight: 600; font-size: 12px;
    }
    .container { max-width: 1140px; margin: 24px auto; padding: 0 24px 40px; }
    .page-head { margin-bottom: 20px; }
    .page-head h1 { margin: 0 0 4px; font-size: 22px; }
    .page-head p { margin: 0; color: #64748B; font-size: 14px; }
    .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 22px; }
    .card {
      background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px;
      padding: 18px 20px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .stat-label { font-size: 12px; font-weight: 600; color: #64748B; margin-bottom: 6px; }
    .stat-value { font-size: 26px; font-weight: 700; color: #0F172A; }
    .stat-sub { font-size: 12px; color: #2563EB; margin-top: 4px; font-weight: 500; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #E2E8F0; }
    th { background: #F8FAFC; color: #334155; font-weight: 700; }
    .badge-status {
      display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700;
    }
    .st-menunggu { background: #FEF9C3; color: #854D0E; }
    .st-disetujui { background: #DBEAFE; color: #1D4ED8; }
    .st-dikembalikan { background: #DCFCE7; color: #166534; }
    .st-ditolak { background: #FEE2E2; color: #991B1B; }
    .flash-ok {
      background: #F0FDF4; color: #166534; border: 1px solid #BBF7D0;
      padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 13px; font-weight: 500;
    }
    .flash-err {
      background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA;
      padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 13px; font-weight: 500;
    }
  </style>
</head>
<body>
<header class="topbar">
  <a class="brand" href="dashboard.php">
    <span class="brand-dot"></span>
    <span>PinjamBarang</span>
  </a>

  <nav class="nav">
    <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="katalog.php" class="<?= $currentPage === 'katalog.php' ? 'active' : '' ?>">Katalog &amp; Ajukan</a>
    <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
      <a href="peminjaman.php" class="<?= $currentPage === 'peminjaman.php' ? 'active' : '' ?>">Persetujuan</a>
      <a href="pengembalian.php" class="<?= $currentPage === 'pengembalian.php' ? 'active' : '' ?>">Pengembalian</a>
      <a href="inventaris.php" class="<?= $currentPage === 'inventaris.php' ? 'active' : '' ?>">Inventaris Barcode</a>
    <?php endif; ?>
    <a href="laporan.php" class="<?= $currentPage === 'laporan.php' ? 'active' : '' ?>">Laporan</a>
  </nav>

  <div class="user-area">
    <span><strong><?= htmlspecialchars($user['nama_lengkap']) ?></strong></span>
    <span class="role-pill"><?= htmlspecialchars($role) ?></span>
    <a class="btn-logout" href="actions/logout.php">Keluar</a>
  </div>
</header>
<main class="container">
<?php
if (!empty($_SESSION['flash_ok'])) {
    echo '<div class="flash-ok">' . htmlspecialchars($_SESSION['flash_ok']) . '</div>';
    unset($_SESSION['flash_ok']);
}
if (!empty($_SESSION['flash_err'])) {
    echo '<div class="flash-err">' . htmlspecialchars($_SESSION['flash_err']) . '</div>';
    unset($_SESSION['flash_err']);
}
?>