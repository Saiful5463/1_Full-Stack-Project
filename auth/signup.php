<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$name  = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$pass  = $_POST['password'] ?? '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
  header('Location: ../login.html?tab=signup&error=invalid'); exit;
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

try {
  $pdo->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)')
      ->execute([$name, $email, $hash]);

  $id = (int)$pdo->lastInsertId();
  $_SESSION['user'] = ['id'=>$id, 'name'=>$name, 'email'=>$email];

  header('Location: ../index.html?ok=welcome');
} catch (Throwable $e) {
  header('Location: ../login.html?tab=signup&error=exists');
}
