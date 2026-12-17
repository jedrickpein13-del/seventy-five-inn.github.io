<?php
$action = substr($page, 5);
if (in_array($action, ['google', 'google-callback'], true)) {
    if ($user) {
        go(dashboard($user));
    }
    require __DIR__ . '/google.php';
    return;
}
if ($action === 'logout') {
    ensure($post);
    signOut();
}
if ($user) {
    go(dashboard($user));
}
if ($action === 'register') {
    require __DIR__ . '/register.php';
    return;
}
if ($action === 'forgot') {
    require __DIR__ . '/forgot.php';
    return;
}
$isLogin = $action === 'login';
$title = $isLogin ? 'Sign In' : 'Reset Password';
$googleReady = false;
if ($isLogin) {
    require_once __DIR__ . '/../../app/google-auth.php';
    $googleReady = googleSignInConfig() !== null;
    $error = $_SESSION['google_signin_error'] ?? null;
    unset($_SESSION['google_signin_error']);
}
$token = field($_GET['token'] ?? '', 64, false);
if ($post) {
    try {
        rateLimit('auth-' . $action, 15);
        $password = $_POST['password'] ?? '';
        if ($isLogin) {
            $email = emailInput($_POST['email'] ?? '');
            $record = one('SELECT u.id,u.password_hash,u.version FROM users u WHERE u.email=? AND ' . ACCOUNT_CAN_SIGN_IN, [$email]);
            ensure(
                is_string($password) &&
                    password_verify(
                        $password,
                        $record['password_hash'] ??
                            '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.',
                    ) &&
                    $record,
                'Invalid email or password.',
            );
            signInAccount($record);
        } else {
            resetPassword($token, newHash($password, $_POST['confirm'] ?? ''));
            flash('Password reset. Sign in with your new password.');
        }
        go('auth/login');
    } catch (InputError $ex) {
        $error = $ex->getMessage();
    }
}
?>
<section class="auth panel pad">
    <?= brand($h['name']) ?>
    <h1 id="auth-title"><?= e($title) ?></h1>
    <p>
        <?= $isLogin ? 'Welcome back! Please sign in to your account.' : 'Choose a new password for your account.' ?>
    </p>
    <?php if (isset($error)): ?>
        <p class="bad notice" role="alert">
            <?= icon('circle-alert') ?>
            <span><?= e($error) ?></span>
        </p>
    <?php endif; ?>
    <?php if ($isLogin && isset($_SESSION['flash'])):

        [$message, $bad] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        ?>
        <p class="notice <?= $bad ? 'bad' : '' ?>" role="status"><?= e($message) ?></p>
    <?php
    endif; ?>
    <?php if ($googleReady): ?>
        <a class="google-signin" href="?p=auth/google&amp;from=login">
            <img src="assets/images/google-g.png" alt="" width="18" height="18"> Sign in with Google
        </a>
        <div class="auth-divider"><span>or use your hotel password</span></div>
    <?php endif; ?>
    <form method="post" class="stack">
        <?= csrf() ?>
        <?php if ($isLogin): ?>
            <label>
                Email
                <input name="email" type="email" required maxlength="190" autocomplete="email">
            </label>
        <?php endif; ?>
        <label>
            Password
            <input
                type="password"
                name="password"
                required
                maxlength="72"
                autocomplete="<?= $isLogin ? 'current-password' : 'new-password' ?>"
            >
        </label>
        <?php if (!$isLogin): ?>
            <small>Use 12 to 72 bytes.</small>
            <label>
                Confirm password
                <input
                    type="password"
                    name="confirm"
                    required
                    autocomplete="new-password"
                    maxlength="72"
                >
            </label>
        <?php else: ?>
            <a href="?p=auth/forgot">Forgot Password?</a>
        <?php endif; ?>
        <button><?= $title ?></button>
        <?php if ($isLogin): ?>
            <div class="center">
                New to <?= e($h['name']) ?>?
                <a href="?p=auth/register">Create Account</a>
            </div>
        <?php else: ?>
            <a class="center" href="?p=auth/login">Back to Sign In</a>
        <?php endif; ?>
    </form>
</section>
