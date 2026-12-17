<?php

const ACCOUNT_ROLES = [
    'admin' => 'Primary admin',
    'co-admin' => 'Co-admin',
    'staff' => 'Staff',
    'customer' => 'Guest',
];

const ACCOUNT_STATUSES = [
    'active' => 'Active',
    'suspended' => 'Suspended',
    'banned' => 'Banned',
    'inactive' => 'Inactive',
    'deleted' => 'Deleted',
];

const ACCOUNT_DIRECTORY_SQL = "SELECT u.id,u.name,u.email,u.version,u.created_at,u.suspended_until,
    r.name AS role,g.id AS guest_id,
    CASE
      WHEN u.deleted_at IS NOT NULL THEN 'deleted'
      WHEN u.banned_at IS NOT NULL THEN 'banned'
      WHEN u.suspended_until>NOW() THEN 'suspended'
      WHEN u.active=0 THEN 'inactive'
      ELSE 'active'
    END AS status
    FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id
    LEFT JOIN guests g ON g.user_id=u.id";

function canManageAccount(array $actor, array $target): bool
{
    if ((int) $actor['id'] === (int) $target['id'] ||
        $target['role'] === 'admin' || $target['status'] === 'deleted') {
        return false;
    }
    return $actor['role'] === 'admin' ||
        ($actor['role'] === 'co-admin' && in_array($target['role'], ['staff', 'customer'], true));
}

function assignableAccountRoles(array $actor): array
{
    $roles = ['customer', 'staff'];
    if ($actor['role'] === 'admin') {
        $roles[] = 'co-admin';
    }
    return array_intersect_key(ACCOUNT_ROLES, array_flip($roles));
}

function manageAccount(array $actor, int $id, string $action, array $data = []): string
{
    requireRole($actor, MANAGEMENT_ROLES);
    return transaction(function () use ($actor, $id, $action, $data) {
        // Lock both accounts in ID order so a concurrent role change cannot authorize a stale request.
        rows('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE', [$actor['id'], $id]);
        $actorRole = val(
            'SELECT r.name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id
             WHERE u.id=? AND u.version=? AND ' . ACCOUNT_CAN_SIGN_IN,
            [$actor['id'], $_SESSION['version']],
        );
        ensure($actorRole === $actor['role'], 'Your account access changed. Sign in again.');
        $target = one(ACCOUNT_DIRECTORY_SQL . ' WHERE u.id=?', [$id]);
        ensure($target, 'Account not found.');
        ensure(canManageAccount($actor, $target), 'You cannot manage this account.');
        if ($action !== 'toggle-staff') {
            ensure(numberInput($data['version'] ?? 0) === (int) $target['version'],
                'This account changed. Reload its details before continuing.');
        }
        $detail = (string) $id;

        switch ($action) {
            case 'role':
                $role = $data['role'] ?? null;
                ensure(is_string($role) && isset(assignableAccountRoles($actor)[$role]), 'Choose an allowed role.');
                ensure($role !== $target['role'], 'Choose a different role.');
                run('UPDATE user_roles SET role_id=(SELECT id FROM roles WHERE name=?) WHERE user_id=?', [$role, $id]);
                if ($role === 'customer' && !$target['guest_id']) {
                    run("INSERT INTO guests(user_id,name,email,phone) VALUES(?,?,?,'')",
                        [$id, $target['name'], $target['email']]);
                } elseif ($role !== 'customer') {
                    run('INSERT INTO staff (user_id,title) VALUES (?,?) ON DUPLICATE KEY UPDATE title=title',
                        [$id, ACCOUNT_ROLES[$role]]);
                }
                $detail .= ' ' . $target['role'] . ' to ' . $role;
                $message = 'Account role updated.';
                break;
            case 'suspend':
                ensure(in_array($target['status'], ['active', 'suspended'], true), 'Restore access before suspending this account.');
                $days = numberInput($data['days'] ?? 0, 1, 365);
                run('UPDATE users SET suspended_until=DATE_ADD(NOW(), INTERVAL ? DAY) WHERE id=?', [$days, $id]);
                $detail .= ' for ' . $days . ' days';
                $message = 'Account suspended.';
                break;
            case 'ban':
                ensure($target['status'] !== 'banned', 'This account is already banned.');
                run('UPDATE users SET banned_at=NOW(),suspended_until=NULL WHERE id=?', [$id]);
                $message = 'Account banned.';
                break;
            case 'restore':
                ensure($target['status'] !== 'active', 'This account already has access.');
                run('UPDATE users SET active=1,banned_at=NULL,suspended_until=NULL WHERE id=?', [$id]);
                $message = 'Account access restored.';
                break;
            case 'delete':
                run("UPDATE users SET active=0,deleted_at=NOW(),password_hash='' WHERE id=?", [$id]);
                $message = 'Account deleted. Hotel records were preserved.';
                break;
            case 'toggle-staff':
                // Support the earlier Settings form without overriding a ban or timed suspension.
                ensure($actor['role'] === 'admin' && $target['role'] === 'staff' &&
                    in_array($target['status'], ['active', 'inactive'], true), 'Manage this account from Accounts.');
                run('UPDATE users SET active=1-active WHERE id=?', [$id]);
                $message = 'Staff access updated.';
                break;
            default:
                throw new InputError('Choose an account action.');
        }

        run('UPDATE users SET version=version+1 WHERE id=?', [$id]);
        run('DELETE FROM password_resets WHERE user_id=?', [$id]);
        audit('account.' . $action, $detail);
        return $message;
    });
}
