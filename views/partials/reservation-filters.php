<form class="panel pad inline filters booking-filters" data-auto-filter>
    <?= hiddenFields([ 'p' => $payment ? 'admin/payments' : 'admin/reservations', ]) ?>
    <label>
        Search bookings
        <input type="search" name="search" maxlength="100" placeholder="Reference, guest or email" value="<?= e($search) ?>">
    </label>
    <label>
        Booking status
        <select name="status"><?= opts(['' => 'All bookings'] + $choices(STATES), $state) ?></select>
    </label>
    <label>
        Payment status
        <select name="pay">
            <?= opts(['' => 'All payments'] + $choices([...PAYMENT_STATES, 'deposit pending', 'deposit paid']), $pay) ?>
        </select>
    </label>
    <?php if (!$payment): ?>
        <label class="check">
            <input type="checkbox" name="open" <?= isset($_GET['open']) ? 'checked' : '' ?>>
            Open requests
        </label>
    <?php endif; ?>
    <a class="btn light" href="<?= e(url($payment ? 'admin/payments' : 'admin/reservations')) ?>"><?= icon('rotate-ccw') ?> Clear</a>
    <noscript><button>Filter</button></noscript>
</form>
