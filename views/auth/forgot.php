<?php
require_once __DIR__ . '/../../app/password-recovery.php';

$recovery = $_SESSION['password_recovery'] ?? null;
$emailToEdit = $_SESSION['recovery_email_to_edit'] ?? '';
unset($_SESSION['recovery_email_to_edit']);

if (isset($recovery['token']) && time() >= $recovery['expires_at']) {
    $emailToEdit = $recovery['email'];
    unset($_SESSION['password_recovery']);
    $recovery = null;
    $error = 'Verification expired. Request a new code to continue.';
}

if ($post) {
    try {
        $step = $_POST['step'] ?? 'start';
        if ($step === 'restart') {
            $_SESSION['recovery_email_to_edit'] = $recovery['email'] ?? '';
            unset($_SESSION['password_recovery']);
        } elseif ($step === 'start') {
            ensure(!$recovery, 'Continue resetting your password or choose a different email.');
            sendPasswordResetCode(emailInput($_POST['email'] ?? ''));
        } elseif ($step === 'finish') {
            ensure(isset($recovery['token']), 'Verify your email before setting a new password.');
            resetPassword($recovery['token'], newHash($_POST['password'] ?? '', $_POST['confirm'] ?? ''));
            unset($_SESSION['password_recovery']);
            flash('Password reset. Sign in with your new password.');
            go('auth/login');
        } else {
            ensure(isset($recovery['code_hash']), 'Request a new code to continue.');
            if ($step === 'resend') {
                sendPasswordResetCode($recovery['email'], $recovery['resend_at']);
            } else {
                ensure($step === 'verify');
                verifyPasswordResetCode($recovery, $_POST['code'] ?? '');
            }
        }
        go($page);
    } catch (InputError $ex) {
        $error = $ex->getMessage();
    }
}

$stage = isset($recovery['token']) ? 'password' : ($recovery ? 'code' : 'email');
$title = match ($stage) {
    'code' => 'Check your email',
    'password' => 'Set a new password',
    default => 'Forgot Password',
};
$mailReady = mailReady();
$emailValue = is_string($_POST['email'] ?? null) ? $_POST['email'] : $emailToEdit;
?>
<section class="auth signup-dialog panel pad">
    <?= brand($h['name']) ?>
    <h1 id="auth-title"><?= e($title) ?></h1>
    <?php if ($stage === 'email'): ?>
        <p>Enter the email address you use for your hotel account.</p>
    <?php elseif ($stage === 'code'): ?>
        <p>If an account is registered to <strong class="signup-email"><?= e($recovery['email']) ?></strong>,
            you’ll get a six-digit code by email.</p>
    <?php else: ?>
        <p class="signup-verified"><?= icon('circle-check') ?> <span><?= e($recovery['email']) ?></span></p>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <p class="notice bad" role="alert"><?= e($error) ?></p>
    <?php elseif ($stage === 'email' && !$mailReady): ?>
        <p class="notice bad" role="status"><?= e(RECOVERY_MAIL_OFFLINE) ?></p>
    <?php endif; ?>

    <?php if ($stage === 'email'): ?>
        <form method="post" class="stack signup-form" <?= $mailReady ? 'data-signup-email' : '' ?>>
            <?= csrf() ?>
            <label for="recovery-email">Email address</label>
            <input id="recovery-email" type="email" name="email" required maxlength="190"
                autocomplete="email" placeholder="you@example.com" value="<?= e($emailValue) ?>">
            <button class="signup-primary" type="submit" name="step" value="start" <?= $mailReady ? '' : 'disabled' ?>>
                Send verification code
            </button>
        </form>
    <?php elseif ($stage === 'code'): ?>
        <?php
        $codeId = 'recovery-code';
        $codeAction = 'Verify code';
        $codeHelp = 'Codes expire after 10 minutes. Check your spam folder if needed.';
        $resendAt = $recovery['resend_at'];
        require __DIR__ . '/../partials/email-code-form.php';
        ?>
    <?php else: ?>
        <form method="post" class="stack">
            <?= csrf() ?>
            <label>
                New password
                <input type="password" name="password" required minlength="12" maxlength="72"
                    autocomplete="new-password" aria-describedby="recovery-password-help">
            </label>
            <small id="recovery-password-help">Use at least 12 characters.</small>
            <label>
                Confirm new password
                <input type="password" name="confirm" required minlength="12" maxlength="72"
                    autocomplete="new-password">
            </label>
            <button class="signup-primary" name="step" value="finish">Save new password</button>
        </form>
    <?php endif; ?>
    <p class="signup-footer"><a href="?p=auth/login">Back to Sign In</a></p>
</section>
