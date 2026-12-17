<?php
require_once __DIR__ . '/mail.php';

const MANAGEMENT_ROLES = ['admin', 'co-admin'];
const HOTEL_TEAM_ROLES = ['admin', 'co-admin', 'staff'];
const ACCOUNT_CAN_SIGN_IN = "u.active=1 AND u.banned_at IS NULL AND u.deleted_at IS NULL
    AND (u.suspended_until IS NULL OR u.suspended_until<=NOW())";

function emailInput($email): string
{
    $email = strtolower(field($email, 190));
    ensure(filter_var($email, FILTER_VALIDATE_EMAIL), 'Enter a valid email address.');
    return $email;
}

function phoneInput($phone): string
{
    $phone = field($phone, 30);
    ensure(
        preg_match('/^\+?[0-9 ()-]+$/D', $phone) && strlen(preg_replace('/\D/', '', $phone)) >= 7,
        'Enter a valid contact number.',
    );
    return $phone;
}

function newHash($password, $confirm): string
{
    ensure(
        is_string($password) &&
            strlen($password) >= 12 &&
            strlen($password) <= 72 &&
            !str_contains($password, "\0"),
        'Use a password with 12–72 bytes.',
    );
    ensure($password === $confirm, 'Passwords do not match.');
    return password_hash($password, PASSWORD_DEFAULT);
}

function account($name, $email, $hash, $role = 'customer', $job = '', ?string $googleSubject = null): int
{
    return transaction(function () use ($name, $email, $hash, $role, $job, $googleSubject) {
        $name = field($name);
        $email = emailInput($email);
        $roleId = val('SELECT id FROM roles WHERE name=? FOR UPDATE', [$role]);
        ensure($roleId);
        if ($role === 'admin') {
            ensure(
                !val('SELECT COUNT(*) FROM user_roles WHERE role_id=?', [$roleId]),
                'Administrator already initialized.',
            );
        }
        ensure(
            !val('SELECT id FROM users WHERE email=?', [$email]),
            'This email is already registered.',
        );
        if ($googleSubject !== null) {
            ensure($role === 'customer');
            ensure(!val('SELECT id FROM users WHERE google_subject=?', [$googleSubject]), 'This Google account is already registered.');
            run('INSERT INTO users(name,email,password_hash,google_subject) VALUES(?,?,?,?)',
                [$name, $email, $hash, $googleSubject]);
        } else {
            run('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)', [$name, $email, $hash]);
        }
        $uid = (int) db()->lastInsertId();
        run('INSERT INTO user_roles VALUES(?,?)', [$uid, $roleId]);
        if ($role === 'customer') {
            run("INSERT INTO guests(user_id,name,email,phone) VALUES(?,?,?,'')", [
                $uid,
                $name,
                $email,
            ]);
        } else {
            run('INSERT INTO staff VALUES(?,?)', [$uid, field($job)]);
        }
        return $uid;
    });
}

function signInAccount(array $record): never
{
    session_regenerate_id(true);
    $resume = $_SESSION['resume'] ?? null;
    $_SESSION = [
        'uid' => $record['id'],
        'version' => $record['version'],
        'csrf' => bin2hex(random_bytes(32)),
    ];
    $user = currentUser();
    if ($resume && $user['role'] === 'customer') {
        go('booking', $resume);
    }
    go(dashboard($user));
}

function currentUser(): ?array
{
    if (!isset($_SESSION['uid'])) {
        return null;
    }
    $u = one(
        'SELECT u.id,u.name,u.email,r.name role,g.id guest_id,g.phone
         FROM users u
         JOIN user_roles x ON x.user_id=u.id
         JOIN roles r ON r.id=x.role_id
         LEFT
         JOIN guests g ON g.user_id=u.id
         WHERE u.id=? AND u.version=? AND ' . ACCOUNT_CAN_SIGN_IN,
        [$_SESSION['uid'], $_SESSION['version']],
    );
    if (!$u) {
        $_SESSION = [];
        session_regenerate_id(true);
        go('auth/login');
    }
    return $u;
}

function rateLimit($key, $limit = 10, ?string $subject = null): void
{
    $id = hash('sha256', $key . '|' . ($subject ?? $_SERVER['REMOTE_ADDR']));
    run(
        'INSERT INTO attempts
         VALUES(?,NOW(),1) ON DUPLICATE KEY UPDATE hits=IF(started<NOW()-INTERVAL 15 MINUTE,1,hits+1),started=IF(hits=1,NOW(),started)',
        [$id],
    );
    ensure(
        val('SELECT hits FROM attempts WHERE bucket=?', [$id]) <= $limit,
        'Please wait 15 minutes before trying again.',
    );
}

function audit($action, $detail): void
{
    run('INSERT INTO audit_logs(actor,action,detail) VALUES(?,?,?)', [
        $_SESSION['uid'] ?? null,
        $action,
        $detail,
    ]);
}

function resetToken($email, ?array $verifiedAccount = null): ?string
{
    return transaction(function () use ($email, $verifiedAccount) {
        $account = one(
            'SELECT u.id,u.version FROM users u WHERE u.email=? AND ' . ACCOUNT_CAN_SIGN_IN . ' FOR UPDATE',
            [$email],
        );
        if (!$account || ($verifiedAccount && $account !== $verifiedAccount)) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        run('REPLACE INTO password_resets VALUES(?,?,NOW()+INTERVAL 30 MINUTE)', [$account['id'], hash('sha256', $token)]);
        return $token;
    });
}

function resetPassword($token, $hash): void
{
    transaction(function () use ($token, $hash) {
        $tokenHash = hash('sha256', $token);
        $uid = val('SELECT user_id FROM password_resets WHERE token_hash=? AND expires>NOW()', [$tokenHash]);
        $allowed = $uid && val(
            'SELECT u.id FROM users u WHERE u.id=? AND ' . ACCOUNT_CAN_SIGN_IN . ' FOR UPDATE',
            [$uid],
        );
        ensure($allowed && val(
            'SELECT user_id FROM password_resets WHERE user_id=? AND token_hash=? AND expires>NOW() FOR UPDATE',
            [$uid, $tokenHash],
        ), 'This password reset is invalid or expired. Request another reset.');
        run('UPDATE users SET password_hash=?,version=version+1 WHERE id=?', [$hash, $uid]);
        run('DELETE FROM password_resets WHERE user_id=?', [$uid]);
    });
}

function dashboard($user): string
{
    return $user['role'] === 'customer' ? 'customer/dashboard' : 'admin/dashboard';
}

function requireRole($user, $roles): void
{
    if (!$user) {
        go('auth/login');
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        throw new InputError('Access denied.');
    }
}

function signOut(): never
{
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
    go('auth/login');
}
