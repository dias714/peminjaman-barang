<?php
// actions/login_proses.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $_SESSION['flash_error'] = 'Email dan password wajib diisi.';
    header('Location: ../index.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = 'Format email tidak valid.';
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT id_user, nama_lengkap, email, username, password, role, status
      FROM users
     WHERE email = :email
     LIMIT 1
");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

$sha256Input = hash('sha256', $password);
$validPassword = $user && (
    hash_equals($user['password'], $sha256Input) ||
    password_verify($password, $user['password'])
);

if (!$user || !$validPassword) {
    $_SESSION['flash_error'] = 'Email atau password tidak sesuai.';
    header('Location: ../index.php');
    exit;
}

if ($user['status'] !== 'aktif') {
    $_SESSION['flash_error'] = 'Akun Anda sedang nonaktif.';
    header('Location: ../index.php');
    exit;
}

unset($user['password']);
$_SESSION['user'] = $user;

header('Location: ../dashboard.php');
exit;