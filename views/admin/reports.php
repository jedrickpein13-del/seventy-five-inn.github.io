<?php
require_once __DIR__ . '/../../app/reports.php';
$title = 'Reports & Analytics';
$from = dateInput(
    $_GET['from'] ?? date('Y-m-01', strtotime('-5 months', strtotime(date('Y-m-01')))),
);
$to = dateInput($_GET['to'] ?? today());
ensure(
    $to >= $from && $to <= shiftDate($from, '+5 years'),
    'Choose a reporting window up to five years.',
);
[$months, $performance, $payments] = analytics($from, $to);
$used = array_sum(array_column($performance, 'occupied_nights'));
$days = nights(['arrival' => $from, 'departure' => $to]) + 1;
$inventory = val("SELECT COUNT(*) FROM rooms WHERE state='available'");
$percent = round(($used / max(1, $days * $inventory)) * 100, 2) . '%';
$groups = [
    'Occupancy' => [
        ['From', 'Through', 'Occupied nights', 'Current rooms', 'Occupancy'],
        [[$from, $to, $used, $inventory, $percent]],
    ],
    'Monthly Trends' => [
        ['Month', 'Bookings', 'Collected (PHP)', 'Refunded (PHP)', 'Net (PHP)'],
        $months,
    ],
    'Room Performance' => [
        ['Category', 'Room', 'Current state', 'Stays', 'Occupied nights', 'Base value (PHP)'],
        $performance,
    ],
    'Payment Events' => [['Status', 'Method', 'Events', 'Amount (PHP)'], $payments],
];
if (isset($_GET['csv'])) {
    exportReports($groups);
}
?>
<div class="spread page-heading">
    <div>
        <h1>Reports &amp; Analytics</h1>
        <p>Choose a date range to update all four reports and the CSV export.</p>
    </div>
    <a data-filter-link class="btn" href="<?= e(url($page, compact('from', 'to') + ['csv' => 1])) ?>">
        <?= icon('download') ?>Export CSV
    </a>
</div>
<form class="inline filters" data-auto-filter>
    <?= hiddenFields([ 'p' => $page, ]) ?>
    <label>
        From
        <input name="from" type="date" value="<?= $from ?>" required>
    </label>
    <label>
        Through
        <input name="to" type="date" value="<?= $to ?>" required>
    </label>
    <a class="btn light" href="?p=admin/reports"><?= icon('rotate-ccw') ?> Clear</a>
    <noscript><button>Apply Dates</button></noscript>
</form>
<div data-filter-results class="stack" aria-live="polite">
    <?php metrics([
        'Net revenue' => [money(array_sum(array_column($months, 4))), 'wallet'],
        'Bookings created' => [array_sum(array_column($months, 1)), 'calendar-days'],
        'Occupancy' => [$percent, 'bed-double'],
    ]);
    ?>
    <div class="inline quick-links">
        <?php foreach (array_keys($groups) as $label): ?>
            <a href="#<?= strtolower(str_replace(' ', '-', $label)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <?php foreach ($groups as $label => [$cols, $data]): ?>
        <section class="stack report-section" id="<?= strtolower(str_replace(' ', '-', $label)) ?>">
            <h2><?= e($label) ?></h2>
            <p><?= match ($label) {
                'Occupancy' => 'Occupied nights compared with today’s sellable rooms across the selected dates.',
                'Monthly Trends' => 'Net revenue equals payments collected minus refunds.',
                'Room Performance' => 'Base value excludes discounts, taxes and fees.',
                'Payment Events' => 'Each recorded change in payment status counts as one event.',
            } ?></p>
            <?php if ($data) {
                reportTable($cols, $data);
            } else {
                echo emptyState('No records in this period.');
            } ?>
        </section>
    <?php endforeach; ?>
</div>
