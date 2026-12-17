<footer class="hotel-footer">
    <div class="wrap">
        <div>
            <?= brand($h['name']) ?>
            <address><?= e($h['address']) ?></address>
        </div>
        <div>
            <h2>Front desk</h2>
            <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $h['phone'])) ?>">
                <?= icon('phone') ?> <?= e($h['phone']) ?>
            </a>
            <a href="mailto:<?= e($h['email']) ?>"><?= icon('mail') ?> <?= e($h['email']) ?></a>
        </div>
        <div>
            <h2>Your stay</h2>
            <a href="?p=rooms">Rooms &amp; Suites <?= icon('arrow-up-right') ?></a>
            <a href="?p=about#about-contact-title">Contact &amp; location <?= icon('arrow-up-right') ?></a>
        </div>
        <?php if ($user): ?>
            <form class="signout" action="?p=auth/logout" method="post">
                <?= csrf() ?>
                <button class="plain"><?= icon('log-out') ?> Sign Out</button>
            </form>
        <?php endif; ?>
    </div>
</footer>
