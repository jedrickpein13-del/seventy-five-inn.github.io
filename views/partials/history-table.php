<div class="table records">
    <table>
        <thead>
            <tr>
                <th>Reference</th>
                <th>Guest / Room</th>
                <th><?= $payment ? 'Payment method' : 'Stay' ?></th>
                <th>Amount</th>
                <th>Payment</th>
                <th><?= $payment ? 'Paid on' : 'Reservation' ?></th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $r): ?>
                <tr>
                    <td data-label="Reference">
                        <a href="?p=<?= $admin ? 'admin' : 'customer' ?>/reservations&id=<?= $r['id'] ?>">
                            <?= e($r['reference']) ?>
                        </a>
                    </td>
                    <td data-label="Guest / Room">
                        <?= e($r['guest_name']) ?>
                        <br>
                        <small><?= $admin ? ($r['qty'] > 1 ? 'Rooms ' : 'Room ') : '' ?><?= e($r['numbers']) ?></small>
                    </td>
                    <td data-label="<?= $payment ? 'Method' : 'Stay' ?>">
                        <?= $payment ? e($r['method']) : nice($r['arrival']) . '<br>' . nice($r['departure']) ?>
                    </td>
                    <td data-label="Amount"><b><?= money($r['total']) ?></b></td>
                    <td data-label="Payment"><?= badge(paymentLabel($r)) ?></td>
                    <td data-label="<?= $payment ? 'Paid on' : 'Reservation' ?>"><?= $payment ? ($r['paid_at'] ? nice($r['paid_at']) : '—') : badge($r['status']) ?></td>
                    <td data-label="Details" class="record-actions">
                        <a href="?p=<?= $admin ? 'admin' : 'customer' ?>/<?= $payment && $admin ? 'payments' : 'reservations' ?>&id=<?= $r['id'] ?>">
                            <?= $admin && $payment ? 'Payment details' : 'View' ?>
                        </a>
                        <?php if ($r['invoice_id']): ?>
                            <?= $admin ? '' : '·' ?>
                            <a href="?p=confirmation&id=<?= $r['id'] ?>&invoice=1">Invoice</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
