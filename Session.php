<?php

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$authenticated = !empty($_SESSION['uid']);
$notice = $authenticated ? null : flash();

echo json_encode([
    'authenticated' => $authenticated,
    'csrf' => csrf(),
    'message' => $notice[0] ?? '',
]);