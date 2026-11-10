<?php

const DEFAULT_MAX_FAILED_LOGINS = 3;

function get_settings(PDO $pdo, int $userId): array
{
    $pdo->prepare('INSERT IGNORE INTO user_settings(user_id) VALUES(?)')->execute([$userId]);

    $statement = $pdo->prepare(
        'SELECT session_minutes,max_failed_logins,force_password_change FROM user_settings WHERE user_id=?'
    );
    $statement->execute([$userId]);
    $row = $statement->fetch();

    return [
        'session_minutes' => (int) $row['session_minutes'],
        'max_failed_logins' => (int) $row['max_failed_logins'],
        'force_password_change' => (bool) $row['force_password_change'],
    ];
}

function save_settings(PDO $pdo, int $userId, int $minutes, int $maxFailed, bool $forceChange): void
{
    $minutes = max(5, min(60, $minutes));
    $maxFailed = max(1, min(10, $maxFailed));

    $pdo->prepare(
        'INSERT INTO user_settings(user_id,session_minutes,max_failed_logins,force_password_change) VALUES(?,?,?,?) '
        . 'ON DUPLICATE KEY UPDATE session_minutes=VALUES(session_minutes),'
        . 'max_failed_logins=VALUES(max_failed_logins),force_password_change=VALUES(force_password_change)'
    )->execute([$userId, $minutes, $maxFailed, $forceChange ? 1 : 0]);
}

function login_attempt_limit(PDO $pdo, int $userId): int
{
    $statement = $pdo->prepare('SELECT max_failed_logins FROM user_settings WHERE user_id=?');
    $statement->execute([$userId]);
    $value = $statement->fetchColumn();

    return $value === false ? DEFAULT_MAX_FAILED_LOGINS : (int) $value;
}
