<?php
function sidebar($admin, $page, $user): void
{
    $prefix = $admin ? 'admin/' : 'customer/';
    $items = $admin
        ? [
            'dashboard' => ['layout-dashboard', 'Overview'],
            'reservations' => ['calendar-check', 'Reservations'],
            'dining' => ['utensils', 'Dining Orders'],
            'rooms' => ['bed-double', 'Rooms'],
            'calendar' => ['calendar-days', 'Calendar'],
            'guests' => ['users', 'Guests'],
            'payments' => ['wallet', 'Payments'],
            'reports' => ['chart-column', 'Reports'],
        ]
        : [
            'dashboard' => ['layout-dashboard', 'Dashboard'],
            'reservations' => ['calendar-check', 'My Reservations'],
            'profile' => ['user-round', 'Profile'],
            'notifications' => ['bell', 'Notifications'],
            'payments' => ['wallet', 'Payment History'],
        ];
    if (in_array($user['role'], MANAGEMENT_ROLES, true)) {
        $items['accounts'] = ['shield-check', 'Accounts'];
    }
    $items['settings'] = ['settings', $admin && $user['role'] !== 'admin' ? 'My Account' : 'Settings'];
    require __DIR__ . '/../views/partials/sidebar.php';
}

function metrics(array $data): void
{
    ?>
    <div class="metrics">
        <?php foreach ($data as $label => [$value, $symbol]): ?>
            <div class="panel"><?= icon($symbol) ?><div><small><?= e($label) ?></small><b><?= e($value) ?></b></div></div>
        <?php endforeach; ?>
    </div>
    <?php
}

function recordHeading(string $heading, array $records): void
{
    echo '<h2 class="record-heading">' . e($heading) . ' <span>' . count($records) . '</span></h2>';
}

function historyTable($records, $admin = false, $payment = false): void
{
    if (!$records) {
        echo emptyState('No records found.');
        return;
    }
    require __DIR__ . '/../views/partials/history-table.php';
}

function passwordForm($user): void
{
    if (isset($_POST['changePassword'])) {
        ensure(
            is_string($_POST['current'] ?? null) &&
                password_verify(
                    $_POST['current'],
                    val('SELECT password_hash FROM users WHERE id=?', [$user['id']]),
                ),
            'Current password is incorrect.',
        );
        $hash = newHash($_POST['password'] ?? '', $_POST['confirm'] ?? '');
        transaction(function () use ($hash, $user) {
            run('UPDATE users SET password_hash=?,version=version+1 WHERE id=?', [
                $hash,
                $user['id'],
            ]);
            run('DELETE FROM password_resets WHERE user_id=?', [$user['id']]);
            audit('password.changed', (string) $user['id']);
        });
        signOut();
    }
    require __DIR__ . '/../views/partials/password-form.php';
}

function activity($uid, $limit = 100): void
{
    $messages = rows(
        'SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT ' . (int) $limit,
        [$uid],
    );
    if (!$messages) {
        echo emptyState('No notifications yet.');
    }
    foreach ($messages as $m): ?>
        <div class="spread line">
            <span><?= icon($m['read_at'] ? 'mail-open' : 'bell') ?> <?= e($m['body']) ?></span>
            <small><?= nice($m['created_at'], 'M j, Y · g:i A') ?></small>
        </div>
    <?php endforeach;
}
