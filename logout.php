<?php

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['uid'])) {
    audit('Logout');
}

session_unset();
session_destroy();
session_start();
flash('You signed out.');
header('Location: index.html');