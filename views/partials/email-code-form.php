<form method="post" class="stack signup-form" data-email-code>
    <?= csrf() ?>
    <label for="<?= $codeId ?>">Verification code</label>
    <div class="otp-entry">
        <input id="<?= $codeId ?>" name="code" type="text" required size="6"
            autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}"
            aria-describedby="<?= $codeId ?>-help">
        <div class="otp-cells" aria-hidden="true"><?= str_repeat('<span></span>', 6) ?></div>
    </div>
    <button class="signup-primary signup-next" name="step" value="verify"><?= $codeAction ?></button>
    <small id="<?= $codeId ?>-help"><?= $codeHelp ?></small>
    <div class="signup-actions">
        <button class="plain resend" name="step" value="resend" formnovalidate
            data-wait="<?= max(0, $resendAt - time()) ?>">Resend code</button>
        <button class="plain" name="step" value="restart" formnovalidate>Change email</button>
    </div>
</form>
