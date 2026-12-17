<?php
const SIGNUP_CODE_TTL = 600;
const SIGNUP_RESEND_DELAY = 60;
const SIGNUP_TRY_LIMIT = 5;
const SIGNUP_MAIL_OFFLINE = 'Verification email is unavailable right now. Please try again later or contact the hotel.';

function startGuestRegistration($email): void
{
    rateLimit('signup-create', 15);
    sendGuestRegistrationCode([
        'email' => emailInput($email),
        'expires_at' => time() + 1800,
    ]);
}

function sendGuestRegistrationCode(array $registration): void
{
    ensure(mailReady(), SIGNUP_MAIL_OFFLINE);
    $now = time();
    ensure($now >= ($registration['resend_at'] ?? 0), 'Please wait one minute between code requests.');
    rateLimit('signup-mail-ip', 15);
    rateLimit('signup-mail-email', 5, $registration['email']);

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash = password_hash($code, PASSWORD_DEFAULT);
    $sent = hotelMail(
        $registration['email'],
        'Verify your guest account',
        "Your registration code is $code. It is valid for up to 10 minutes.\n\n" .
            'If you did not request a guest account, you can ignore this email.',
    );
    ensure($sent, 'We could not send the verification email. Please try again.');

    $registration['code_hash'] = $codeHash;
    $registration['code_expires_at'] = min($registration['expires_at'], time() + SIGNUP_CODE_TTL);
    $registration['resend_at'] = time() + SIGNUP_RESEND_DELAY;
    $registration['tries'] = 0;
    $_SESSION['guest_registration'] = $registration;
}

function verifyGuestRegistration(array $registration, $code): void
{
    ensure(time() < $registration['code_expires_at'], 'This code has expired. Request a new code.');
    ensure($registration['tries'] < SIGNUP_TRY_LIMIT, 'Too many incorrect attempts. Request a new code.');
    ensure(is_string($code) && preg_match('/^[0-9]{6}$/D', $code), 'Enter the six-digit code from your email.');
    $_SESSION['guest_registration']['tries']++;
    ensure(password_verify($code, $registration['code_hash']), 'That code is incorrect. Check your email and try again.');

    session_regenerate_id(true);
    $_SESSION['guest_registration'] = [
        'email' => $registration['email'],
        'name' => $registration['name'] ?? '',
        'expires_at' => time() + 1800,
        'verified' => true,
    ];
}

function finishGuestRegistration(array $registration, array $data): int
{
    ensure(!empty($registration['verified']), 'Verify your email first.');
    ensure(isset($data['agree']), 'Please accept the hotel policies.');
    $name = field($data['name'] ?? '');
    $subject = $registration['google_subject'] ?? null;
    $hash = $subject ? password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)
        : newHash($data['password'] ?? '', $data['confirm'] ?? '');
    $uid = account($name, $registration['email'], $hash, googleSubject: $subject);
    unset($_SESSION['guest_registration']);
    return $uid;
}
