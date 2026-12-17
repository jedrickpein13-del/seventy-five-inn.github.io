<?php
require_once __DIR__ . '/../../app/dining.php';
$title = 'Dining Orders';
if ($post) {
    $id = numberInput($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    ensure(in_array($status, ['confirmed', 'declined'], true), 'Choose how to respond to the order.');
    transaction(function () use ($id, $status) {
        $updated = run(
            "UPDATE dining_orders SET status=?, staff_note=?, reviewed_at=NOW() WHERE id=? AND status='pending'",
            [$status, field($_POST['note'] ?? '', 250, false), $id],
        );
        ensure($updated->rowCount() === 1, 'This order has already been reviewed or no longer exists.');
        audit('dining.' . $status, (string) $id);
    });
    flash('Order ' . $status . '.');
    go($page);
}

$pending = rows("SELECT id, guest_name, guest_phone, items, status, created_at, room_number
    FROM dining_orders WHERE status='pending' ORDER BY id LIMIT 100");
$recent = rows("SELECT id, guest_name, guest_phone, items, status, staff_note, room_number, reviewed_at
    FROM dining_orders WHERE status<>'pending' ORDER BY reviewed_at DESC, id DESC LIMIT 30");
?>
<div class="spread page-heading">
    <div>
        <h1>Dining Orders</h1>
        <p>Review the oldest orders first. Guests can see your note with the order status.</p>
    </div>
    <?php if ($recent): ?>
        <a class="btn light" href="#reviewed"><?= icon('history') ?> Recently reviewed</a>
    <?php endif; ?>
</div>
<?php recordHeading(count($pending) === 100 ? 'Awaiting Review · showing first' : 'Awaiting Review', $pending); ?>
<?php if (!$pending): ?>
    <div class="empty"><?= icon('circle-check') ?> No dining orders awaiting review.</div>
<?php endif; ?>
<?php foreach ($pending as $order): ?>
    <article class="panel pad order-ticket">
        <div class="spread">
            <h3>Order #<?= (int) $order['id'] ?> · <?= e($order['guest_name']) ?></h3>
            <span class="destination">
                <?= icon($order['room_number'] === null ? 'shopping-bag' : 'bed-double') ?>
                <?= e(diningDestination($order['room_number'])) ?>
            </span>
        </div>
        <p class="inline">
            <span><?= icon('clock') ?> <?= nice($order['created_at'], 'M j, g:i A') ?></span>
            <span><?= icon('phone') ?> <?= e($order['guest_phone']) ?></span>
        </p>
        <div class="order-review">
            <div><?php require __DIR__ . '/../partials/dining-order-items.php'; ?></div>
            <form method="post" class="stack">
                <?= csrf() . hiddenFields(['id' => $order['id']]) ?>
                <label>
                    Note to guest <small>(optional)</small>
                    <input name="note" maxlength="250" placeholder="Ready time or reason for declining">
                </label>
                <div class="inline">
                    <button name="status" value="confirmed"><?= icon('check') ?> Confirm Order</button>
                    <button class="light" name="status" value="declined">Decline</button>
                </div>
            </form>
        </div>
    </article>
<?php endforeach; ?>
<?php if ($recent): ?>
    <section id="reviewed" class="stack">
        <?php recordHeading('Recently Reviewed', $recent); ?>
        <div class="panel reviewed-orders">
            <?php foreach ($recent as $order): ?>
                <details>
                    <summary>
                        <b>Order #<?= (int) $order['id'] ?> · <?= e($order['guest_name']) ?></b>
                        <small><?= e(diningDestination($order['room_number'])) ?></small>
                        <small><?= nice($order['reviewed_at'], 'M j, g:i A') ?></small>
                        <?= badge($order['status']) ?> <?= icon('chevron-down') ?>
                    </summary>
                    <div>
                        <p><?= icon('phone') ?> <?= e($order['guest_phone']) ?></p>
                        <?php require __DIR__ . '/../partials/dining-order-items.php'; ?>
                        <?php if ($order['staff_note'] !== ''): ?>
                            <p><b>Note to guest</b> · <?= e($order['staff_note']) ?></p>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
