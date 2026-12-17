<?php
require_once __DIR__ . '/../../app/google-auth.php';

$flow = $_SESSION['google_signin'] ?? null;
$returnTo = ($action === 'google' ? ($_GET['from'] ?? '') : ($flow['return_to'] ?? '')) === 'login'
    ? 'login'
    : 'register';
try {
    $config = googleSignInConfig();
    ensure($config, 'Google sign-in is not available. Continue with email.');
    if ($action === 'google') {
        ensure(!$post);
        rateLimit('google-start', 15);
        beginGoogleSignIn($config, $returnTo);
    }
    $state = $_GET['state'] ?? null;
    ensure(!$post && $flow && time() < $flow['expires_at'] &&
        is_string($state) && hash_equals($flow['state'], $state),
        'This Google sign-in request expired. Start again to continue.');
    unset($_SESSION['google_signin']);
    ensure(!isset($_GET['error']), 'Google sign-in was cancelled.');
    $identity = googleIdentity($config, $flow, field($_GET['code'] ?? '', 2048));
    $record = one(
        'SELECT u.id,u.version,r.name AS role, (' . ACCOUNT_CAN_SIGN_IN . ') AS allowed
         FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON ur.role_id=r.id
         WHERE u.google_subject=?',
        [$identity['google_subject']],
    );
    if ($record) {
        ensure($record['role'] === 'customer' && $record['allowed'], 'Google sign-in is unavailable for this account.');
        signInAccount($record);
    }

    ensure(!val('SELECT id FROM users WHERE email=?', [$identity['email']]),
        'An account already uses this email. Sign in with its hotel password.');
    session_regenerate_id(true);
    $_SESSION['guest_registration'] = $identity + ['verified' => true, 'expires_at' => time() + 1800];
    go('auth/register');
} catch (InputError $ex) {
    $_SESSION['google_signin_error'] = $ex->getMessage();
    go('auth/' . $returnTo);
}
