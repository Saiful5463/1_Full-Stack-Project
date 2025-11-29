<?php
declare(strict_types=1);
session_start();

$dsn  = 'mysql:host=127.0.0.1;dbname=event_mgmt;charset=utf8mb4';
$user = 'root';
$pass = ''; // XAMPP default is empty

$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $user, $pass, $options);

function current_user(): ?array {
  return $_SESSION['user'] ?? null;
}

function require_login(): array {
  $u = current_user();
  if (!$u) {
    header('Location: ../login.html?error=login_required');
    exit;
  }
  return $u;
}

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}