<?php
// index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
$error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Sistem Peminjaman Barang</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
    body {
      margin: 0; min-height: 100vh; display: grid; place-items: center;
      background: #F8FAFC; color: #0F172A;
    }
    .card {
      width: 100%; max-width: 390px; background: #FFFFFF;
      border: 1px solid #E2E8F0; border-radius: 12px; padding: 28px;
      box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
    }
    .badge {
      display: inline-block; background: #EFF6FF; color: #2563EB;
      border: 1px solid #BFDBFE; font-size: 12px; font-weight: 600;
      padding: 4px 10px; border-radius: 999px; margin-bottom: 12px;
    }
    h1 { margin: 0 0 6px; font-size: 20px; }
    p.sub { margin: 0 0 20px; font-size: 13px; color: #64748B; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
    input {
      width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1;
      border-radius: 8px; font-size: 14px; margin-bottom: 14px;
    }
    input:focus { outline: none; border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
    button {
      width: 100%; padding: 11px; border: none; border-radius: 8px;
      background: #2563EB; color: #FFFFFF; font-size: 14px; font-weight: 600; cursor: pointer;
    }
    button:hover { background: #1D4ED8; }
    .alert {
      background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA;
      padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px;
    }
  </style>
</head>
<body>
  <div class="card">
    <span class="badge">Inventaris &amp; Barcode</span>
    <h1>Masuk Aplikasi</h1>
    <p class="sub">Masuk menggunakan email terdaftar pada <code>db_peminjaman_barang</code>.</p>

    <?php if ($error): ?>
      <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="actions/login_proses.php" method="POST">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autofocus placeholder="contoh: petugas1@peminjaman.local">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required placeholder="Masukkan password">

      <button type="submit">Masuk</button>
    </form>
  </div>
</body>
</html>