<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: index.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    $currentRole = $_SESSION['user']['role'] ?? '';
    if (!in_array($currentRole, $roles, true)) {
        http_response_code(403);
        die("Akses ditolak: peran Anda tidak memiliki izin untuk halaman ini.");
    }
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}