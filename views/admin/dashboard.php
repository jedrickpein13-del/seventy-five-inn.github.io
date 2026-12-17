<?php
require_once __DIR__ . '/../../app/reports.php';

$title = 'Hotel Overview';
$date = today();
$rooms = rows("SELECT b.*, (b.is_private OR c.is_private) AS is_private
    FROM rooms b JOIN room_categories c ON c.id=b.category_id WHERE b.state<>'archived'");
$states = array_count_values(array_map(static function ($room) use ($date) {
    $state = roomState($room, $date);
    return $state === 'available' && $room['is_private'] ? 'private' : $state;
}, $rooms));
$occupied = $states['occupied'] ?? 0;
$available = $states['available'] ?? 0;
$maintenance = $states['maintenance'] ?? 0;
$inventory = count($rooms) - $maintenance;
$occupancy = round(100 * $occupied / max(1, $inventory), 1);
$revenue = val(
    "SELECT COALESCE(SUM(IF(status IN ('paid','deposit'),amount,IF(status='refunded',-amount,0))),0)
     FROM payment_events",
);
$start = date('Y-m-01', strtotime('-5 months', strtotime(substr($date, 0, 7) . '-01')));
$months = monthlyTrends($start, $date);
$todayCounts = one(
    "SELECT COUNT(IF(arrival=?,1,NULL)) AS arrivals, COUNT(IF(departure=?,1,NULL)) AS departures
     FROM reservations WHERE status<>'cancelled' AND (arrival=? OR departure=?)",
    [$date, $date, $date, $date],
);
$summary = [
    ['Total reservations', number_format((int) val('SELECT COUNT(*) FROM reservations')), 'calendar-check', 'Across all dates'],
    ['Available rooms', number_format($available), 'bed-double', 'Open for guest bookings today'],
    ['Net revenue', money($revenue), 'wallet', 'All-time payments less refunds'],
];
$tasks = [
    ["Today's check-ins", $todayCounts['arrivals'], 'log-in', 'admin/calendar', ['mode' => 'day']],
    ["Today's check-outs", $todayCounts['departures'], 'log-out', 'admin/calendar', ['mode' => 'day']],
    ['Open guest requests', val("SELECT COUNT(*) FROM cancellation_requests WHERE status='open'"), 'bell', 'admin/reservations', ['open' => 1]],
    ['Dining orders to review', val("SELECT COUNT(*) FROM dining_orders WHERE status='pending'"), 'utensils', 'admin/dining', []],
];
?>
<div class="overview-heading">
    <div>
        <a class="overview-date" href="?p=admin/calendar&amp;mode=day">
            <?= icon('calendar-days') ?>
            <time datetime="<?= e($date) ?>"><?= e(nice($date, 'l, F j, Y')) ?></time>
        </a>
        <h1>Hotel Overview</h1>
        <p>Welcome back, <?= e($user['name']) ?>.</p>
    </div>
    <a class="btn overview-create" href="?p=booking&amp;new=1"><?= icon('plus') ?> Create Reservation</a>
</div>

<div class="overview-grid">
    <div class="overview-main">
        <div class="overview-metrics">
            <?php foreach ($summary as [$label, $value, $symbol, $context]): ?>
                <section class="overview-surface overview-metric">
                    <span class="overview-icon"><?= icon($symbol) ?></span>
                    <h2><?= e($label) ?></h2>
                    <strong><?= e($value) ?></strong>
                    <p><?= e($context) ?></p>
                </section>
            <?php endforeach; ?>
        </div>

        <section class="overview-surface overview-trends" aria-labelledby="overview-trends-title">
            <div class="overview-section-head">
                <div>
                    <h2 id="overview-trends-title">Monthly Trends</h2>
                    <p><?= e(nice($start, 'M Y')) ?> to <?= e(nice($date, 'M Y')) ?></p>
                </div>
                <fieldset class="overview-chart-controls">
                    <legend>Trend to display</legend>
                    <label><input type="radio" name="overview-trend" value="revenue" checked><span>Revenue</span></label>
                    <label><input type="radio" name="overview-trend" value="bookings"><span>Bookings</span></label>
                </fieldset>
            </div>
            <?php foreach ([['revenue', 2, 'Revenue collected'], ['bookings', 1, 'Reservations created']] as [$key, $column, $label]):
                $peak = max(1, ...array_column($months, $column));
                $initial = end($months);
                $format = $key === 'revenue' ? 'money' : 'number_format';
            ?>
                <div class="overview-plot" data-overview-plot="<?= $key ?>">
                    <div class="overview-chart-readout" aria-live="polite">
                        <strong data-plot-value><?= e($format($initial[$column])) ?></strong>
                        <span><?= e($label) ?> <span class="overview-chart-month" data-plot-label><?= e($initial[0]) ?></span></span>
                    </div>
                    <div class="overview-bars">
                        <?php foreach ($months as $month => $values):
                            $value = $format($values[$column]);
                            $selected = $month === substr($date, 0, 7);
                        ?>
                            <button type="button" class="plain overview-bar" data-plot-month="<?= e($values[0]) ?>"
                                data-value="<?= e($value) ?>" aria-pressed="<?= $selected ? 'true' : 'false' ?>"
                                aria-label="<?= e($values[0] . ' ' . $label . ' ' . $value) ?>">
                                <span class="overview-bar-track" aria-hidden="true">
                                    <progress value="<?= e($values[$column]) ?>" max="<?= e($peak) ?>"></progress>
                                    <span class="overview-bar-value"><?= e($value) ?></span>
                                </span>
                                <span class="overview-bar-month"><?= e(nice($month . '-01', 'M')) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <a class="overview-link" href="<?= e(url('admin/reports', ['from' => $start, 'to' => $date])) ?>">
                Full reports <?= icon('arrow-up-right') ?>
            </a>
        </section>
    </div>

    <aside class="overview-side" aria-label="Hotel operations summary">
        <section class="overview-occupancy">
            <div class="overview-section-head">
                <h2>Room Occupancy</h2>
                <span class="overview-icon"><?= icon('bed-double') ?></span>
            </div>
            <strong class="overview-percent"><?= e($occupancy) ?><span>%</span></strong>
            <p><?= e($occupied) ?> of <?= e($inventory) ?> rooms occupied</p>
            <progress value="<?= e($occupied) ?>" max="<?= e(max(1, $inventory)) ?>"
                aria-label="Room occupancy"></progress>
            <dl class="overview-room-counts">
                <div><dt>Available</dt><dd><?= e($available) ?></dd></div>
                <div><dt>Reserved</dt><dd><?= e($states['reserved'] ?? 0) ?></dd></div>
                <div><dt>Maintenance</dt><dd><?= e($maintenance) ?></dd></div>
            </dl>
            <a class="overview-link" href="?p=admin/rooms">Manage rooms <?= icon('arrow-right') ?></a>
        </section>

        <section class="overview-surface overview-tasks">
            <h2>Front Desk</h2>
            <ul>
                <?php foreach ($tasks as [$label, $count, $symbol, $route, $params]): ?>
                    <li>
                        <a href="<?= e(url($route, $params)) ?>">
                            <span class="overview-icon"><?= icon($symbol) ?></span>
                            <span><?= e($label) ?></span>
                            <strong><?= e($count) ?></strong>
                            <?= icon('chevron-right') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>

<section class="overview-surface overview-table">
    <div class="overview-section-head">
        <h2>Recent Reservations</h2>
        <a class="overview-link" href="?p=admin/reservations">View all <?= icon('arrow-right') ?></a>
    </div>
    <?php historyTable(rows(RES_SQL . ' ORDER BY r.created_at DESC LIMIT 8'), true); ?>
</section>

<section class="overview-surface overview-table">
    <div class="overview-section-head">
        <h2>Room Categories</h2>
        <a class="overview-link" href="?p=admin/rooms">View rooms <?= icon('arrow-right') ?></a>
    </div>
    <?php reportTable(
        ['Category', 'Rooms', 'Sellable inventory', 'Rate (₱)'],
        rows(
            "SELECT c.name,COUNT(b.id),SUM(IF(b.state='available' AND b.is_private=0 AND c.is_private=0,1,0)),c.rate
             FROM room_categories c
             LEFT JOIN rooms b ON b.category_id=c.id
             GROUP BY c.id,c.name,c.rate,c.is_private",
        ),
    ); ?>
</section>
