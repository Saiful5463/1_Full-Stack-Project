<?php
declare(strict_types=1);
require __DIR__ . '/../lib/db.php';

$_SESSION = [];
session_destroy();
header('Location: ../login.html?ok=logged_out');
