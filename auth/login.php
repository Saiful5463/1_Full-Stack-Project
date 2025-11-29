<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$email = strtolower(trim($_POST['email'] ?? ''));
$pass  = $_POST['password'] ?? '';

$stmt = $pdo->prepare('SELECT id,name,email,password_hash FROM users WHERE email=? LIMIT 1');
$stmt->execute([$email]);
$u = $stmt->fetch();

if (!$u || !password_verify($pass, $u['password_hash'])) {
  header('Location: ../login.html?error=bad_credentials'); exit;
}

$_SESSION['user'] = ['id'=>$u['id'], 'name'=>$u['name'], 'email'=>$u['email']];
header('Location: ../index.html');
