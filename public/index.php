<?php
require __DIR__ . '/../app/common.php';
require __DIR__ . '/../app/inventory.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/booking.php';
require __DIR__ . '/../app/portal.php';
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$instance = databaseInstance();
$sessions = __DIR__ . '/../storage/sessions/' . $instance;
if (!is_dir($sessions)) {
    @mkdir($sessions, 0700, true);
}
session_save_path($sessions);
session_name('AURELIA' . $instance);
if (!session_start()) {
    http_response_code(503);
    exit('Session storage unavailable.');
}
$now = time();
if (($_SESSION['last'] ?? $now) < $now - 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last'] = $now;
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
header(
    "Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'",
);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$root = __DIR__ . '/../views/';
$page = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'home';
$user = null;
$method = $_SERVER['REQUEST_METHOD'];
$post = $method === 'POST';
$bufferLevel = ob_get_level();
ob_start();
try {
    if ($post) {
        ensure(
            hash_equals($_SESSION['csrf'], field($_POST['csrf'] ?? '')),
            'This form expired. Refresh and try again.',
        );
    }
    $user = currentUser();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $routes = [
        'home', 'about', 'amenities', 'rooms', 'details', 'booking', 'confirmation',
        'kornerstone', 'kornerstone-order',
        'customer/dashboard', 'customer/reservations', 'customer/profile',
        'customer/payments', 'customer/settings', 'customer/notifications',
        'admin/dashboard', 'admin/reservations', 'admin/dining', 'admin/payments',
        'admin/guests', 'admin/rooms', 'admin/settings', 'admin/calendar', 'admin/reports', 'admin/accounts',
    ];
    $auth = in_array(
        $page,
        ['auth/login', 'auth/register', 'auth/forgot', 'auth/reset', 'auth/logout', 'auth/google', 'auth/google-callback'],
        true,
    );
    $admin = str_starts_with($page, 'admin/');
    $customer = str_starts_with($page, 'customer/');
    if ($admin) {
        requireRole($user, HOTEL_TEAM_ROLES);
        require_once __DIR__ . '/../app/operations.php';
    }
    if ($customer) {
        requireRole($user, ['customer']);
    }
    if (!$auth && !in_array($page, $routes, true)) {
        http_response_code(404);
        throw new InputError('Page not found.');
    }
    $roomResultsOnly = $page === 'rooms' &&
        $method === 'GET' &&
        ($_SERVER['HTTP_X_ROOM_RESULTS'] ?? '') === '1';
    if (!$roomResultsOnly) {
        $h = hotel();
    }
    require $root . ($auth ? 'auth/form' : $page) . '.php';
    if ($roomResultsOnly) {
        ob_end_flush();
        return;
    }

    $accountDialog = in_array($page, ['auth/login', 'auth/register', 'auth/forgot'], true);
    if ($accountDialog) {
        $dialog = ob_get_contents();
        ob_clean();
        require $root . 'home.php';
    }
    $body = ob_get_contents();
    ob_clean();
    require $root . 'layout.php';
    ob_end_flush();
} catch (Throwable $ex) {
    while (ob_get_level() > $bufferLevel) {
        ob_end_clean();
    }
    $known = $ex instanceof InputError;
    if (!$known) {
        error_log($ex);
    }
    if (http_response_code() < 400) {
        http_response_code($known ? 422 : 500);
    }
    $message = $known
        ? $ex->getMessage()
        : 'We could not complete your request. Please try again or contact the hotel.';
    require $root . 'error.php';
}
