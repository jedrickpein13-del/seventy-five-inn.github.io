<header class="site-header">
    <div class="wrap top">
        <?php if (!$portal): ?>
            <button
                class="mobile plain"
                aria-label="Toggle navigation"
                aria-expanded="false"
                aria-controls="mainnav"
                data-menu="mainnav"
            >
                <?= icon('menu') ?>
            </button>
        <?php endif; ?>
        <div class="header-brand"><?= brand($h['name']) ?></div>
        <?php if ($portal): ?>
            <div class="portal-account">
                <a class="hotel-website" href="?p=home" aria-label="View Hotel Website">
                    <?= icon('globe') ?>
                    <span><span class="hotel-website-prefix">Hotel </span>Website</span>
                    <?= icon('arrow-right') ?>
                </a>
                <a
                    href="?p=<?= $admin ? 'admin/reservations&open=1' : 'customer/notifications' ?>"
                    aria-label="<?= $admin ? 'Open requests' : 'Notifications' ?>"
                >
                    <?= icon('bell') ?>
                    <?php
                    $alerts = $admin
                        ? val("SELECT COUNT(*) FROM cancellation_requests WHERE status='open'")
                        : val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL', [$user['id']]);
                    if ($alerts) {
                        echo '<b>' . $alerts . '</b>';
                    }
                    ?>
                </a>
                <a
                    href="?p=<?= $admin ? 'admin/settings' : 'customer/profile' ?>"
                    aria-label="Account"
                >
                    <span class="wide"><?= e($user['name']) ?></span>
                    <strong><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></strong>
                </a>
            </div>
        <?php else: ?>
            <?php $accountLabel = $user ? 'My Account' : 'Sign In'; ?>
            <nav id="mainnav" aria-label="Main navigation">
                <?php foreach (
                    [
                        'home' => 'Home',
                        'rooms' => 'Rooms',
                        'amenities' => 'Amenities',
                        'kornerstone' => 'Dining',
                        'about' => 'About Us',
                    ]
                    as $dest => $label
                ):
                    $current = $dest === $page || ($dest === 'home' && $accountDialog) || (
                        $dest === 'rooms' && in_array($page, ['details', 'booking', 'confirmation'], true)
                    );
                ?>
                    <a
                        class="<?= $current ? 'current' : '' ?>"
                        <?= $current ? 'aria-current="page"' : '' ?>
                        href="?p=<?= $dest ?>"
                    >
                        <?= $label ?>
                        <?php if ($current): ?><span class="nav-mark" aria-hidden="true"></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="actions">
                <a
                    class="btn outline"
                    aria-label="<?= $accountLabel ?>"
                    href="?p=<?= $user ? dashboard($user) : 'auth/login' ?>"
                >
                    <?= icon('user-round') ?>
                    <span><?= $accountLabel ?></span>
                </a>
                <a class="btn header-book" href="?p=rooms">Book Now <?= icon('arrow-up-right') ?></a>
            </div>
        <?php endif; ?>
    </div>
</header>
