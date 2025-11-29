<?php
// /api/register.php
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

    $eventId = (int)($_POST['event_id'] ?? 0);
    $action  = strtolower(trim((string)($_POST['action'] ?? 'register')));

    if ($eventId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'bad_event_id']);
        exit;
    }

  // Ensure event exists
    $ev = $pdo->prepare('SELECT id, capacity FROM events WHERE id = ? LIMIT 1');
    $ev->execute([$eventId]);
    $event = $ev->fetch();
    if (!$event) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'event_not_found']);
        exit;
    }

    if ($action === 'unregister') {
        $pdo->prepare('DELETE FROM registrations WHERE event_id = ? AND user_id = ?')
            ->execute([$eventId, $me['id']]);
        echo json_encode(['ok' => true, 'mode' => 'unregister']);
        exit;
    }

  // action === 'register'
  // Optional capacity check
    if (!is_null($event['capacity'])) {
        $cnt = $pdo->prepare('SELECT COUNT(*) AS c FROM registrations WHERE event_id = ?');
        $cnt->execute([$eventId]);
        $current = (int)($cnt->fetch()['c'] ?? 0);
        if ($current >= (int)$event['capacity']) {
            echo json_encode(['ok' => false, 'error' => 'full']);
            exit;
        }
    }

  // Prevent duplicate registration
    $exists = $pdo->prepare('SELECT 1 FROM registrations WHERE event_id = ? AND user_id = ?');
    $exists->execute([$eventId, $me['id']]);
    if ($exists->fetch()) {
        echo json_encode(['ok' => true, 'mode' => 'already_registered']);
        exit;
    }

    $pdo->prepare('INSERT INTO registrations (event_id, user_id) VALUES (?, ?)')
        ->execute([$eventId, $me['id']]);

    echo json_encode(['ok' => true, 'mode' => 'register']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server', 'message' => $e->getMessage()]);
}
