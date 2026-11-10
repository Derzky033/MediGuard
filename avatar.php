<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$id = (int) ($_GET['id'] ?? $_SESSION['uid']);

$statement = $pdo->prepare('SELECT avatar FROM users WHERE id=?');
$statement->execute([$id]);
$file = $statement->fetchColumn();

$path = $file ? __DIR__ . '/uploads/avatars/' . basename($file) : null;

if (!$path || !is_file($path)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path);

if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($path);
