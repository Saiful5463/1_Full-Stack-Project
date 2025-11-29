<?php
// /api/update_event.php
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

    $id        = (int)($_POST['id'] ?? 0);
    $title     = trim((string)($_POST['title'] ?? ''));
    $venue     = trim((string)($_POST['venue'] ?? ''));
    $starts_at = trim((string)($_POST['starts_at'] ?? ''));
    $ends_at   = trim((string)($_POST['ends_at'] ?? ''));
    $capacity  = isset($_POST['capacity']) && $_POST['capacity'] !== '' ? (int)$_POST       ['capacity'] : null;
    $desc      = trim((string)($_POST['description'] ?? ''));

    if ($id <= 0 || $title === '' || $starts_at === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'invalid_input']);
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

    $stmt = $pdo->prepare(
        'UPDATE events
            SET title = ?, description = ?, venue = ?, starts_at = ?, ends_at = ?, capacity = ?
            WHERE id = ? AND user_id = ?'
    );
    $stmt->execute([
        $title,
        ($desc !== '' ? $desc : null),
        ($venue !== '' ? $venue : null),
        $starts_at,
        ($ends_at !== '' ? $ends_at : null),
        $capacity,
        $id,
        $me['id'],
    ]);

    echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server', 'message' => $e->getMessage()]);
    }
