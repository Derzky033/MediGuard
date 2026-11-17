<?php

require_once __DIR__ . '/mailer.php';

function issue_otp(PDO $pdo, int $userId, string $purpose, string $email): bool
{
    $count = $pdo->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id=? AND created_at > NOW() - INTERVAL 15 MINUTE');
    $count->execute([$userId]);

    if ((int) $count->fetchColumn() >= 3) {
        return false;
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

       if ($purpose === 'reset_password') {
        $subject = 'MediGuard: Your password reset code';
        $body = "Hello,\n\n"
            . "We received a request to reset your MediGuard password. Use this code:\n\n"
            . "    $code\n\n"
            . "The code expires in 10 minutes. Your password will not change unless this code is entered.\n"
            . "If you did not request a reset, you can ignore this email. Do not share this code with anyone.\n\n"
            . "MediGuard Security";
    } else {
        $subject = 'MediGuard: Verify your recovery email';
        $body = "Hello,\n\n"
            . "Use this code to verify your recovery email for MediGuard:\n\n"
            . "    $code\n\n"
            . "The code expires in 10 minutes.\n"
            . "If you did not request this, you can ignore this email. Do not share this code with anyone.\n\n"
            . "MediGuard Security";
    }

    send_mail($email, $subject, $body);

    $pdo->prepare('UPDATE otp_codes SET used=1 WHERE user_id=? AND purpose=? AND used=0')
        ->execute([$userId, $purpose]);

    $pdo->prepare('INSERT INTO otp_codes(user_id,purpose,target_email,code_hash,expires_at) VALUES(?,?,?,?,NOW() + INTERVAL 10 MINUTE)')
        ->execute([$userId, $purpose, $email, password_hash($code, PASSWORD_DEFAULT)]);

    return true;
}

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
