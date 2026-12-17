<?php
require_once __DIR__ . '/../../app/rooms.php';
$title = 'Settings';
if ($user['role'] !== 'admin') {
    echo '<div class="page-heading"><h1>My Account</h1><p>' . e($user['name']) . ' · ' . e($user['email']) . '</p></div>';
    passwordForm($user);
    return;
}
if ($post && !isset($_POST['changePassword'])) {
    $action = $_POST['action'] ?? '';
    if ($action === 'sender') {
        configureSender($user, $_POST);
        audit('settings.sender', isset($_POST['disconnect']) ? 'disconnected' : 'connected');
        flash(
            isset($_POST['disconnect'])
                ? 'Gmail disconnected.'
                : 'Gmail connected for verification codes and password resets.',
        );
        go($page);
    } elseif ($action === 'hotel') {
        run(
            'UPDATE hotel_settings
             SET name=?,phone=?,email=?,address=?,policy=?,cancellation=?,tax_pct=?,fee_pct=?,notify=?
             WHERE id=1',
            [
                field($_POST['name'] ?? ''),
                phoneInput($_POST['phone'] ?? ''),
                emailInput($_POST['email'] ?? ''),
                field($_POST['address'] ?? '', 250),
                field($_POST['policy'] ?? '', 2000),
                field($_POST['cancellation'] ?? '', 2000),
                decimalInput($_POST['tax_pct'] ?? '', 100),
                decimalInput($_POST['fee_pct'] ?? '', 100),
                (int) isset($_POST['notify']),
            ],
        );
    } elseif ($action === 'staff') {
        account(
            $_POST['name'] ?? '',
            $_POST['email'] ?? '',
            newHash($_POST['password'] ?? '', $_POST['confirm'] ?? ''),
            'staff',
            $_POST['title'] ?? '',
        );
    } elseif ($action === 'toggle') {
        require_once __DIR__ . '/../../app/accounts.php';
        flash(manageAccount($user, numberInput($_POST['id'] ?? 0), 'toggle-staff'));
        go($page);
    } else {
        ensure(false);
    }
    audit('settings.' . $action, (string) ($_POST['id'] ?? ''));
    flash('Settings updated.');
    go($page);
}
?>
<div class="page-heading">
    <h1>Settings</h1>
    <p>Manage hotel details, booking policies and staff access.</p>
</div>
<div class="inline quick-links">
    <a href="#hotel"><?= icon('building-2') ?> Hotel information</a>
    <a href="#policies"><?= icon('file-text') ?> Policies</a>
    <a href="#team"><?= icon('users') ?> Staff accounts</a>
    <?php if (localMailSetup()): ?>
        <a href="#delivery"><?= icon('mail') ?> Email delivery</a>
    <?php endif; ?>
    <a href="#security"><?= icon('lock') ?> Password</a>
</div>
<form class="stack panel pad" method="post" id="hotel">
    <?= csrf() ?>
    <h2>Hotel Information</h2>
    <div class="pair">
        <?php foreach (
            [
                'name' => 'Hotel name',
                'address' => 'Address',
                'email' => 'Email',
                'phone' => 'Phone',
                'tax_pct' => 'Tax (%)',
                'fee_pct' => 'Service fee (%)',
            ]
            as $k => $label
        ):
        ?>
            <label>
                <?= $label ?>
                <?php if ($k === 'address'): ?>
                    <textarea name="address" required rows="2" maxlength="250"><?= e($h[$k]) ?></textarea>
                <?php else: ?>
                    <input name="<?= $k ?>" required value="<?= e($h[$k]) ?>">
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
    </div>
    <h2 id="policies">Policies &amp; notifications</h2>
    <div class="pair">
        <?php foreach (['policy' => 'Booking policy', 'cancellation' => 'Cancellation policy'] as $k => $label): ?>
            <label>
                <?= $label ?>
                <textarea name="<?= $k ?>" required rows="3"><?= e($h[$k]) ?></textarea>
            </label>
        <?php endforeach; ?>
    </div>
    <label class="check">
        <input name="notify" type="checkbox" <?= $h['notify'] ? 'checked' : '' ?>>
        Enable in-app guest notifications
    </label>
    <button name="action" value="hotel">Save Settings</button>
</form>
<article class="panel pad stack" id="team">
    <div class="spread">
        <h2>Staff Accounts</h2>
        <a href="?p=admin/accounts&amp;role=staff">Manage staff access <?= icon('arrow-right') ?></a>
    </div>
    <details>
        <summary><?= icon('user-plus') ?> Create Staff Account <?= icon('chevron-down') ?></summary>
        <form method="post" class="stack">
            <?= csrf() ?>
            <div class="pair">
                <?php foreach (
                    [
                        'name' => 'Full name',
                        'title' => 'Job title',
                        'email' => 'Email',
                        'password' => 'Initial password',
                        'confirm' => 'Confirm password',
                    ]
                    as $k => $label
                ):
                ?>
                    <label>
                        <?= $label ?>
                        <input
                            name="<?= $k ?>"
                            type="<?= in_array($k, ['password', 'confirm']) ? 'password' : 'text' ?>"
                            required
                        >
                    </label>
                <?php endforeach; ?>
            </div>
            <button name="action" value="staff">Create Staff Account</button>
        </form>
    </details>
</article>
<?php if (localMailSetup()):
    $senderEmail = gmailSender()['email'] ?? null;
?>
    <section class="panel pad stack" id="delivery">
        <h2>Automatic email delivery</h2>
        <p><?= $senderEmail
            ? 'Verification codes and password reset emails are sent from ' . e($senderEmail) . '.'
            : 'Connect a Gmail account to send verification codes and password reset emails.' ?></p>
        <details>
            <summary><?= $senderEmail ? 'Manage Gmail connection' : 'Connect Gmail' ?> <?= icon('chevron-down') ?></summary>
            <form method="post" class="stack">
                <?= csrf() . hiddenFields(['action' => 'sender']) ?>
                <?php if (!$senderEmail): ?>
                    <div class="pair">
                        <label>Gmail address
                            <input type="email" name="sender" required autocomplete="off">
                        </label>
                        <label>Google App Password
                            <input type="password" name="app_password" required maxlength="32" autocomplete="off">
                        </label>
                    </div>
                    <small>Connecting sends a test message to this address before saving the connection.</small>
                <?php endif; ?>
                <label>Hotel admin password
                    <input type="password" name="current" required autocomplete="current-password">
                </label>
                <?php if ($senderEmail): ?>
                    <button class="danger" name="disconnect" value="1" data-confirm="Disconnect Gmail?"
                        data-detail="This removes the saved sender from the hotel server.">Disconnect Gmail</button>
                <?php else: ?>
                    <button>Connect Gmail</button>
                <?php endif; ?>
            </form>
        </details>
    </section>
<?php endif; ?>
<section id="security"><?php passwordForm($user); ?></section>
