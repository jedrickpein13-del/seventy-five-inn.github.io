<?php
require_once __DIR__ . '/../../app/signup.php';
require_once __DIR__ . '/../../app/google-auth.php';

$error = $_SESSION['google_signin_error'] ?? null;
$emailToEdit = $_SESSION['signup_email_to_edit'] ?? '';
unset($_SESSION['google_signin_error'], $_SESSION['signup_email_to_edit']);

$registration = $_SESSION['guest_registration'] ?? null;
if ($registration && time() >= $registration['expires_at']) {
    unset($_SESSION['guest_registration']);
    $registration = null;
}
if ($post) {
    try {
        $step = $_POST['step'] ?? 'start';
        if ($step === 'start') {
            ensure(!$registration, 'Continue your registration or choose a different email.');
            startGuestRegistration($_POST['email'] ?? '');
        } elseif ($step === 'restart') {
            $_SESSION['signup_email_to_edit'] = $registration['email'] ?? '';
            unset($_SESSION['guest_registration']);
        } else {
            ensure($registration, 'Your registration session expired. Enter your email to request a new code.');
            if ($step === 'finish') {
                $uid = finishGuestRegistration($registration, $_POST);
                if (isset($registration['google_subject'])) {
                    signInAccount(['id' => $uid, 'version' => 1]);
                }
                flash('Email verified. Your account is ready. Please sign in.');
                go('auth/login');
            }

            ensure(empty($registration['verified']), 'Your email is verified. Finish creating your account.');
            if ($step === 'resend') {
                sendGuestRegistrationCode($registration);
            } else {
                ensure($step === 'verify');
                verifyGuestRegistration($registration, $_POST['code'] ?? '');
            }
        }
        go($page);
    } catch (InputError $ex) {
        $error = $ex->getMessage();
        $registration = $_SESSION['guest_registration'] ?? null;
    }
}

$stage = !$registration ? 'email' : (!empty($registration['verified']) ? 'profile' : 'code');
$title = match ($stage) {
    'code' => 'Check your email',
    'profile' => 'Finish creating your account',
    default => 'Create Account',
};
$mailReady = mailReady();
$googleReady = googleSignInConfig() !== null;
$emailValue = is_string($_POST['email'] ?? null) ? $_POST['email'] : $emailToEdit;
$nameValue = is_string($_POST['name'] ?? null) ? $_POST['name'] : ($registration['name'] ?? '');
?>
<section class="auth signup-dialog panel pad">
    <?= brand($h['name']) ?>
    <h1 id="auth-title"><?= e($title) ?></h1>
    <?php if ($stage === 'email'): ?>
        <p>Book stays and manage your reservations at <?= e($h['name']) ?>.</p>
    <?php elseif ($stage === 'code'): ?>
        <p>Enter the six-digit code we sent to <strong class="signup-email"><?= e($registration['email']) ?></strong>.</p>
    <?php else: ?>
        <p class="signup-verified"><?= icon('circle-check') ?> <span><?= e($registration['email']) ?></span></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="notice bad" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($stage === 'email'): ?>
        <?php if ($googleReady): ?>
            <a class="google-signin" href="?p=auth/google">
                <img src="assets/images/google-g.png" alt="" width="18" height="18"> Continue with Google
            </a>
        <?php else: ?>
            <button class="google-signin" type="button" disabled aria-describedby="google-unavailable">
                <img src="assets/images/google-g.png" alt="" width="18" height="18"> Continue with Google
            </button>
            <small id="google-unavailable" class="signup-provider-note">Google sign-in is currently unavailable.</small>
        <?php endif; ?>
        <div class="auth-divider"><span>or continue with email</span></div>
        <?php if (!$mailReady && !$error): ?>
            <p class="notice bad" role="status"><?= e(SIGNUP_MAIL_OFFLINE) ?></p>
        <?php endif; ?>
        <form method="post" class="stack signup-form" <?= $mailReady ? 'data-signup-email' : '' ?>>
            <?= csrf() . hiddenFields(['step' => 'start']) ?>
            <label for="signup-email">Email address</label>
            <input id="signup-email" type="email" name="email" required maxlength="190" autocomplete="email"
                placeholder="you@example.com" value="<?= e($emailValue) ?>">
            <button class="signup-primary" type="submit" <?= $mailReady ? '' : 'disabled' ?>>Continue</button>
        </form>
        <p class="signup-footer">Already have an account? <a href="?p=auth/login">Sign in</a></p>
    <?php elseif ($stage === 'code'): ?>
        <?php
        $codeId = 'signup-code';
        $codeAction = 'Continue';
        $codeHelp = 'Codes are valid for up to 10 minutes. Check spam if the email hasn’t arrived.';
        $resendAt = $registration['resend_at'];
        require __DIR__ . '/../partials/email-code-form.php';
        ?>
        <p class="signup-footer">Already have an account? <a href="?p=auth/login">Sign in with password</a></p>
    <?php else: ?>
        <form method="post" class="stack signup-profile">
            <?= csrf() ?>
            <label>
                Full name
                <input name="name" required maxlength="100" autocomplete="name" value="<?= e($nameValue) ?>">
            </label>
            <?php if (!isset($registration['google_subject'])): ?>
                <label>
                    Password
                    <input type="password" name="password" required minlength="12" maxlength="72"
                        autocomplete="new-password" aria-describedby="signup-password-help">
                </label>
                <small id="signup-password-help">Use at least 12 characters.</small>
                <label>
                    Confirm password
                    <input type="password" name="confirm" required minlength="12" maxlength="72"
                        autocomplete="new-password">
                </label>
            <?php endif; ?>
            <details>
                <summary>Hotel and privacy policies</summary>
                <p><?= e($h['policy'] . ' ' . $h['cancellation']) ?>
                    We store contact information to manage stays and payment records.</p>
            </details>
            <label class="check">
                <input type="checkbox" name="agree" required <?= isset($_POST['agree']) ? 'checked' : '' ?>>
                I agree to these policies.
            </label>
            <button class="signup-primary" name="step" value="finish">Create account</button>
            <button class="plain signup-change" name="step" value="restart" formnovalidate>Use a different email</button>
        </form>
        <p class="signup-footer">Already have an account? <a href="?p=auth/login">Sign in</a></p>
    <?php endif; ?>
</section>
