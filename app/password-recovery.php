<?php

const RECOVERY_CODE_TTL = 600;
const RECOVERY_RESEND_DELAY = 60;
const RECOVERY_CODE_ATTEMPTS = 5;
const RECOVERY_MAIL_OFFLINE = 'Password reset email is unavailable. Contact the hotel for help accessing your account.';

function sendPasswordResetCode(string $email, int $resendAt = 0): void
{
    ensure(mailReady(), RECOVERY_MAIL_OFFLINE);
    ensure(time() >= $resendAt, 'Please wait one minute between code requests.');
    rateLimit('recovery-send-ip', 10);
    rateLimit('recovery-send-email', 5, $email);

    $account = one(
        'SELECT u.id,u.version FROM users u WHERE u.email=? AND ' . ACCOUNT_CAN_SIGN_IN,
        [$email],
    );
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    if ($account && !hotelMail(
        $email,
        'Your password reset code',
        "Your password reset code is $code. It expires in 10 minutes.\n\n" .
            'If you did not request this code, you can ignore this email.',
    )) {
        error_log('Password reset code delivery failed.');
        $account = null;
    }

    $_SESSION['password_recovery'] = [
        'email' => $email,
        'account' => $account,
        'code_hash' => $hash,
        'expires_at' => time() + RECOVERY_CODE_TTL,
        'resend_at' => time() + RECOVERY_RESEND_DELAY,
        'attempts' => 0,
    ];
}

function verifyPasswordResetCode(array $recovery, $code): void
{
    ensure(isset($recovery['code_hash']) && time() < $recovery['expires_at'],
        'This code expired. Request a new code.');
    ensure($recovery['attempts'] < RECOVERY_CODE_ATTEMPTS, 'Too many attempts. Request a new code.');
    ensure(is_string($code) && preg_match('/^[0-9]{6}$/D', $code), 'Enter the six-digit code from your email.');

    $_SESSION['password_recovery']['attempts']++;
    ensure(password_verify($code, $recovery['code_hash']) && $recovery['account'],
        'This code is invalid or expired. Check your email or request a new code.');
    $token = resetToken($recovery['email'], $recovery['account']);
    ensure($token, 'This code is invalid or expired. Request a new code.');

    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['password_recovery'] = [
        'email' => $recovery['email'],
        'token' => $token,
        'expires_at' => time() + RECOVERY_CODE_TTL,
    ];
}
