<?php

require_once __DIR__ . '/mailer.php';

// Creates a 6-digit code, emails it, and stores only a hash. Returns false when rate limited.
function issue_otp(PDO $pdo, int $userId, string $purpose, string $email): bool
{
    $count = $pdo->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id=? AND created_at > NOW() - INTERVAL 15 MINUTE');
    $count->execute([$userId]);

    if ((int) $count->fetchColumn() >= 3) {
        return false;
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $subject = $purpose === 'reset_password' ? 'MediGuard password reset code' : 'MediGuard verification code';
    send_mail(
        $email,
        $subject,
        "Your code is: $code\n\nIt expires in 10 minutes. If you did not ask for this, you can ignore this email."
    );

    $pdo->prepare('UPDATE otp_codes SET used=1 WHERE user_id=? AND purpose=? AND used=0')
        ->execute([$userId, $purpose]);

    $pdo->prepare('INSERT INTO otp_codes(user_id,purpose,target_email,code_hash,expires_at) VALUES(?,?,?,?,NOW() + INTERVAL 10 MINUTE)')
        ->execute([$userId, $purpose, $email, password_hash($code, PASSWORD_DEFAULT)]);

    return true;
}

// Returns the email the code was sent to when correct, otherwise null.
function check_otp(PDO $pdo, int $userId, string $purpose, string $code): ?string
{
    $statement = $pdo->prepare(
        'SELECT id,code_hash,target_email,attempts FROM otp_codes '
        . 'WHERE user_id=? AND purpose=? AND used=0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1'
    );
    $statement->execute([$userId, $purpose]);
    $row = $statement->fetch();

    if (!$row || (int) $row['attempts'] >= 5) {
        return null;
    }

    $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);

    if (!password_verify($code, $row['code_hash'])) {
        return null;
    }

    $pdo->prepare('UPDATE otp_codes SET used=1 WHERE id=?')->execute([$row['id']]);

    return $row['target_email'];
}
