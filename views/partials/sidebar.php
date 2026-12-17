<aside class="side">
    <button class="plain" data-portal-menu hidden aria-controls="side-links" aria-expanded="false">
        <?= icon('menu') ?> <span><?= $admin ? 'Hotel Operations' : 'My Account' ?></span>
        <?= icon('chevron-down') ?>
    </button>
    <div id="side-links" role="navigation" aria-label="<?= $admin ? 'Hotel operations' : 'My account' ?>">
        <?php foreach ($items as $dest => [$symbol, $label]): ?>
            <?php if ($admin && in_array($dest, ['dashboard', 'payments'], true)): ?>
                <small><?= $dest === 'dashboard' ? 'Front desk' : 'Management' ?></small>
            <?php endif; ?>
            <a href="?p=<?= $prefix . $dest ?>" class="<?= $page === $prefix . $dest ? 'active' : '' ?>"
                title="<?= e($label) ?>" <?= $page === $prefix . $dest ? 'aria-current="page"' : '' ?>>
                <?= icon($symbol) ?>
                <span><?= $label ?></span>
                <?php if (
                        $dest === 'notifications' &&
                        ($count = val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL', [
                            $user['id'],
                        ]))
                    ):
                ?>
                    <b><?= $count ?></b>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <form method="post" action="?p=auth/logout">
            <?= csrf() ?>
            <button class="plain" title="Sign Out"><?= icon('log-out') ?><span>Sign Out</span></button>
        </form>
    </div>
</aside>
