<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';
header('Content-Type: application/json; charset=utf-8');

$q     = trim((string)($_GET['q'] ?? ''));
$limit = (int)($_GET['limit'] ?? 50);
if ($limit < 1) $limit = 50;
if ($limit > 200) $limit = 200;

if ($q === '') {
  $stmt = $pdo->prepare(
    "SELECT e.id, e.user_id, e.title, e.description, e.venue, e.starts_at, e.ends_at, e.capacity,
            u.name AS organizer_name
      FROM events e
      JOIN users u ON u.id = e.user_id
      ORDER BY e.starts_at DESC
      LIMIT ?"
  );
  $stmt->bindValue(1, $limit, PDO::PARAM_INT);
} else {
  $like = '%'.strtolower($q).'%';
  $stmt = $pdo->prepare(
    "SELECT e.id, e.user_id, e.title, e.description, e.venue, e.starts_at, e.ends_at, e.capacity,
            u.name AS organizer_name
      FROM events e
      JOIN users u ON u.id = e.user_id
      WHERE LOWER(CONCAT_WS(' ', COALESCE(e.title,''), COALESCE(e.description,''), COALESCE(e.venue,''), COALESCE(u.name,''))) LIKE ?
      ORDER BY e.starts_at DESC
      LIMIT ?"
  );
  $stmt->bindValue(1, $like, PDO::PARAM_STR);
  $stmt->bindValue(2, $limit, PDO::PARAM_INT);
}
$stmt->execute();

echo json_encode(['ok'=>true, 'events'=>$stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
