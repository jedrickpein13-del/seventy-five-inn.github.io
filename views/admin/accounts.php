<?php
require_once __DIR__ . '/../../app/accounts.php';

requireRole($user, MANAGEMENT_ROLES);
$title = 'Accounts';
$id = isset($_GET['id']) ? numberInput($_GET['id']) : null;

if ($post) {
    ensure($id, 'Choose an account.');
    $message = manageAccount($user, $id, field($_POST['action'] ?? '', 20), $_POST);
    flash($message);
    go($page, ['id' => $id]);
}

if (!$id):
    $search = field($_GET['q'] ?? '', 100, false);
    $role = field($_GET['role'] ?? '', 20, false);
    $status = field($_GET['status'] ?? '', 20, false);
    ensure($role === '' || isset(ACCOUNT_ROLES[$role]), 'Choose an account role.');
    ensure($status === '' || isset(ACCOUNT_STATUSES[$status]), 'Choose an account status.');
    $records = rows(
        'SELECT directory.* FROM (' . ACCOUNT_DIRECTORY_SQL . ") directory
         WHERE (name LIKE ? OR email LIKE ?) AND (?='' OR role=?)
         AND ((?='' AND status<>'deleted') OR status=?)
         ORDER BY FIELD(role,'admin','co-admin','staff','customer'),name,id",
        ["%$search%", "%$search%", $role, $role, $status, $status],
    );
?>
    <div class="spread page-heading">
        <div>
            <h1>Accounts</h1>
            <p>Search sign-in accounts and manage their roles and access.</p>
        </div>
        <a class="btn light" href="?p=admin/guests"><?= icon('users') ?> Guest directory</a>
    </div>
    <form class="panel pad filters account-filters" data-auto-filter>
        <?= hiddenFields(['p' => $page]) ?>
        <label>Search accounts
            <input type="search" name="q" maxlength="100" placeholder="Name or email" value="<?= e($search) ?>">
        </label>
        <label>Role
            <select name="role"><?= opts(['' => 'All roles'] + ACCOUNT_ROLES, $role) ?></select>
        </label>
        <label>Access
            <select name="status"><?= opts(['' => 'Current accounts'] + ACCOUNT_STATUSES, $status) ?></select>
        </label>
        <a class="btn light" href="?p=admin/accounts"><?= icon('rotate-ccw') ?> Clear</a>
        <noscript><button>Filter</button></noscript>
    </form>
    <div class="stack" data-filter-results aria-live="polite">
        <?php recordHeading($status === 'deleted' ? 'Deleted accounts' : 'Account directory', $records); ?>
        <?php if (!$records): ?>
            <?= emptyState('No accounts match these filters.') ?>
        <?php else: ?>
            <div class="table records">
                <table>
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th><th>Details</th></tr></thead>
                    <tbody>
                        <?php foreach ($records as $record): ?>
                            <tr>
                                <td data-label="Name"><b><?= e($record['name']) ?></b></td>
                                <td data-label="Email"><?= e($record['email']) ?></td>
                                <td data-label="Role"><?= e(ACCOUNT_ROLES[$record['role']]) ?></td>
                                <td data-label="Access">
                                    <?= badge($record['status']) ?>
                                    <?php if ($record['status'] === 'suspended'): ?>
                                        <small class="account-until">Until <?= nice($record['suspended_until'], 'M j, Y g:i A') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="record-actions">
                                    <a href="<?= e(url($page, ['id' => $record['id']])) ?>">
                                        <?= canManageAccount($user, $record) ? 'Manage account' : 'View account' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php
    return;
endif;

$record = one(ACCOUNT_DIRECTORY_SQL . ' WHERE u.id=?', [$id]);
if (!$record) {
    http_response_code(404);
    throw new InputError('Account not found.');
}
$formFields = csrf() . hiddenFields(['version' => $record['version']]);
$canManage = canManageAccount($user, $record);
?>
<div class="spread page-heading">
    <div>
        <a href="?p=admin/accounts"><?= icon('arrow-left') ?> All accounts</a>
        <h1><?= e($record['name']) ?></h1>
        <p><?= e($record['email']) ?></p>
    </div>
    <?php if ($record['guest_id']): ?>
        <a class="btn light" href="<?= e(url('admin/guests', ['id' => $record['guest_id']])) ?>">
            <?= icon('user-round') ?> Guest profile
        </a>
    <?php endif; ?>
</div>
<div class="panel pad spread account-overview">
    <div>
        <small>Role</small>
        <b><?= e(ACCOUNT_ROLES[$record['role']]) ?></b>
    </div>
    <div>
        <small>Access</small>
        <?= badge($record['status']) ?>
        <?php if ($record['status'] === 'suspended'): ?>
            <small>Until <?= nice($record['suspended_until'], 'M j, Y g:i A') ?> (Manila time)</small>
        <?php endif; ?>
    </div>
    <div>
        <small>Account created</small>
        <b><?= $record['created_at'] ? nice($record['created_at']) : '—' ?></b>
    </div>
</div>
<?php if ($canManage): ?>
    <div class="pair account-actions">
        <form method="post" class="panel pad stack" data-confirm="Change account role?"
            data-detail="The account will use the selected role and will need to sign in again.">
            <?= $formFields ?>
            <h2><?= icon('shield') ?> Account role</h2>
            <label>New role
                <select name="role" required>
                    <?= opts(['' => 'Choose a role'] + array_diff_key(assignableAccountRoles($user), [$record['role'] => true]), '') ?>
                </select>
            </label>
            <button name="action" value="role">Change role</button>
        </form>
        <?php if (in_array($record['status'], ['active', 'suspended'], true)): ?>
            <form method="post" class="panel pad stack" data-confirm="Suspend this account?"
                data-detail="Sign-in is blocked for the selected number of days. Access returns automatically afterward.">
                <?= $formFields ?>
                <h2><?= icon('clock') ?> Temporary suspension</h2>
                <label>Number of days
                    <input type="number" name="days" min="1" max="365" value="7" required>
                </label>
                <button class="light" name="action" value="suspend">
                    <?= $record['status'] === 'suspended' ? 'Update suspension' : 'Suspend account' ?>
                </button>
            </form>
        <?php endif; ?>
        <section class="panel pad stack">
            <h2><?= icon('lock-keyhole') ?> Sign-in access</h2>
            <?php if ($record['status'] !== 'active'): ?>
                <form method="post" data-confirm="Restore account access?"
                    data-detail="This clears the restriction and lets the account sign in again.">
                    <?= $formFields ?>
                    <button class="light" name="action" value="restore">Restore access</button>
                </form>
            <?php endif; ?>
            <?php if ($record['status'] !== 'banned'): ?>
                <p>A ban blocks sign-in until an administrator restores access.</p>
                <form method="post">
                    <?= $formFields ?>
                    <button class="danger" name="action" value="ban" data-confirm="Ban this account?"
                        data-detail="The account will be signed out and blocked from signing in.">Ban account</button>
                </form>
            <?php endif; ?>
        </section>
        <section class="panel pad stack">
            <h2><?= icon('trash-2') ?> Delete account</h2>
            <p>Permanently remove sign-in access and keep reservations, payments, and audit history.</p>
            <form method="post">
                <?= $formFields ?>
                <button class="danger" name="action" value="delete"
                    data-confirm="Permanently delete this sign-in account?"
                    data-detail="<?= e($record['name']) ?> will lose access. This action is permanent.">
                    Delete account
                </button>
            </form>
        </section>
    </div>
<?php elseif ($record['status'] === 'deleted'): ?>
    <p class="panel pad">Sign-in access was permanently removed. Linked hotel records are still available.</p>
<?php else: ?>
    <p class="panel pad">This account is protected. You can review its details here.</p>
<?php endif; ?>
