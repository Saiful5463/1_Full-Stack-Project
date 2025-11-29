<?php
// /api/delete_event.php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $me = require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad_event_id']);
    exit;
    }

  // Ownership check
    $own = $pdo->prepare('SELECT user_id FROM events WHERE id = ?');
    $own->execute([$id]);
    $row = $own->fetch();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'event_not_found']);
        exit;
    }
    if ((int)$row['user_id'] !== (int)$me['id']) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit;
    }

  // Delete registrations first (FK safety)
    $pdo->prepare('DELETE FROM registrations WHERE event_id = ?')->execute([$id]);
  // Delete event
    $pdo->prepare('DELETE FROM events WHERE id = ? AND user_id = ?')->execute([$id, $me['id']]);

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server', 'message' => $e->getMessage()]);
}
