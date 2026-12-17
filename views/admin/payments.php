<?php
$title = 'Payments';
if (!isset($_GET['id'])) {
    ?>
    <div class="page-heading">
        <h1>Payments</h1>
        <p>Open a payment to verify a deposit, record a balance or review transactions.</p>
    </div>
    <?php
    $records = reservationList(true);
    echo '<div data-filter-results class="stack" aria-live="polite">';
    recordHeading('Payment records', $records);
    historyTable($records, true, true);
    echo '</div>';
    return;
}
$id = numberInput($_GET['id']);
if ($post) {
    verifyPayment($id, $user, $_POST);
    flash('Payment record updated.');
    go($page, ['id' => $id]);
}
$r = reservation($id, $user);
$actions = paymentActions($r);
?>
<div class="page-heading">
    <a href="?p=admin/payments"><?= icon('arrow-left') ?> All payments</a>
    <h1><?= e($r['reference']) ?></h1>
</div>
<section class="panel pad">
    <?php staySummary($r); ?>
    <div class="inline">
        <a class="btn light" href="?p=admin/reservations&id=<?= $id ?>"><?= icon('calendar-check') ?> View Reservation</a>
        <?php if ($r['invoice_id']): ?>
            <a class="btn light" href="?p=confirmation&invoice=1&id=<?= $id ?>"><?= icon('printer') ?> View &amp; Print Invoice</a>
        <?php endif; ?>
    </div>
</section>
<?php if ($actions):
    $amount = reset($actions);
    $displayAmount = money($amount);
    $next = array_keys($actions);
    $label = match ($next[0]) {
        'deposit' => 'Verify 10% Down Payment',
        'paid' => 'Record Remaining Balance',
        'refunded' => 'Record Refund',
        default => 'Record Status',
    };
?>
    <form
        method="post"
        class="stack panel pad"
        data-confirm="<?= e($label) ?>?"
        data-detail="This records <?= $displayAmount ?> in the hotel’s records. It won’t charge or refund the guest."
    >
        <?= csrf() . hiddenFields(['amount' => $amount]) ?>
        <div class="spread">
            <h2><?= icon('wallet') ?> Manual Verification</h2>
            <strong class="verification-amount"><?= $displayAmount ?></strong>
        </div>
        <p>
            Verify <?= $displayAmount ?> outside the website first. Check the reference against your payment records and make sure it hasn’t been used before.
        </p>
        <?php if (count($next) === 1):
            echo hiddenFields(['status' => $next[0]]);
        else:
        ?>
            <label>
                New status
                <select name="status"><?= opts(array_combine($next, array_map('ucfirst', $next)), '') ?></select>
            </label>
        <?php endif; ?>
        <label>
            Receipt reference or verification note
            <input name="evidence" maxlength="160" required placeholder="Never enter bank or card details">
        </label>
        <label class="check">
            <input type="checkbox" name="verified" required>
            I verified this status for <?= $displayAmount ?>.
        </label>
        <button><?= e($label) ?></button>
    </form>
<?php endif; ?>
<?php
$events = rows(
    'SELECT x.*,u.name
     FROM payment_events x
     LEFT
     JOIN users u ON u.id=x.actor
     WHERE payment_id=?
     ORDER BY x.id DESC',
    [$r['payment_id']],
);
recordHeading('Transaction History', $events);
if (!$events) {
    echo emptyState('No transactions recorded.');
}
foreach ($events as $event):
?>
    <div class="panel pad">
        <div class="spread">
            <div class="inline"><?= badge($event['status']) ?> <b><?= money($event['amount']) ?></b></div>
            <small><?= nice($event['created_at'], 'M j, Y g:i A') ?></small>
        </div>
        <p><?= e(($event['name'] ? $event['name'] . ' · ' : '') . $event['evidence']) ?></p>
    </div>
<?php endforeach; ?>
