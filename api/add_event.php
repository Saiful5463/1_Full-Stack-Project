<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$title = trim($_POST['title'] ?? '');
$desc  = trim($_POST['description'] ?? '');
$venue = trim($_POST['venue'] ?? '');
$start = trim($_POST['starts_at'] ?? '');
$end   = trim($_POST['ends_at'] ?? '');
$cap   = $_POST['capacity'] === '' ? null : (int)$_POST['capacity'];

if ($title === '' || $start === '') {
  header('Location: ../add_event.html?error=invalid'); exit;
}

$pdo->prepare("INSERT INTO events (user_id,title,description,venue,starts_at,ends_at,capacity)
                VALUES (?,?,?,?,?,?,?)")
    ->execute([$me['id'], $title, $desc ?: null, $venue ?: null, $start, $end ?: null, $cap]);

header('Location: ../index.html?ok=event_created');
