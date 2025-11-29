<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';
header('Content-Type: application/json; charset=utf-8');

echo json_encode(['ok'=>(bool)current_user(), 'user'=>current_user()]);
