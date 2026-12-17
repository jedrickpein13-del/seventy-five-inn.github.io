<div class="summary">
    <div class="stay-overview">
        <h3><?= e($r['room_name']) ?></h3>
        <p>
            <?= stayText($r) ?>
            <br>
            Room assignment: <?= e($r['numbers']) ?> · <?= money($r['rate']) ?> per night per room
        </p>
        <div class="pair">
            <div>
                <b><?= e($r['guest_name']) ?></b>
                <br>
                <?= e($r['email']) ?>
                <br>
                <?= e($r['phone']) ?>
            </div>
            <div>
                <?= e($r['method']) ?> <?= badge(paymentLabel($r)) ?>
                <br>
                Reservation <?= badge($r['status']) ?>
            </div>
        </div>
        <?php if (trim((string) $r['requests']) !== ''): ?>
            <p><b>Special requests</b><br><?= e($r['requests']) ?></p>
        <?php endif; ?>
    </div>
    <div class="stay-costs"><?php breakdown($r); ?></div>
</div>
