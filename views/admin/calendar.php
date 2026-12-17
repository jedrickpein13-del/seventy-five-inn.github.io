<?php
$title = 'Calendar';
$mode = $_GET['mode'] ?? 'week';
ensure(in_array($mode, ['day', 'week', 'month'], true));
$date = dateInput($_GET['date'] ?? today());
$start = $mode === 'month' ? substr($date, 0, 7) . '-01' : $date;
$end = shiftDate($start, "+1 $mode");
$days = [];
for ($d = $start; $d < $end; $d = shiftDate($d, '+1 day')) {
    $days[] = $d;
}
$events = rows(
    "SELECT r.*,x.room_id,b.number AS room_number
     FROM reservations r
     JOIN reservation_rooms x ON r.id=x.reservation_id
     JOIN rooms b ON b.id=x.room_id
     WHERE r.status<>'cancelled' AND r.arrival<? AND r.departure>=?
     ORDER BY r.arrival",
    [$end, $start],
);
$grid = [];
foreach ($events as $event) {
    $last = $event['checked_out_at']
        ? substr($event['checked_out_at'], 0, 10)
        : $event['departure'];
    foreach ($days as $day) {
        if ($day >= $event['arrival'] && $day < $last) {
            $grid[$event['room_id']][$day] = $event;
        }
    }
}
?>
<div class="page-heading">
    <h1>Reservation Calendar</h1>
    <p>Select a date for the daily view or a booking to see reservation details.</p>
</div>
<div class="spread panel pad calendar-tools">
    <form class="inline calendar-controls" data-auto-filter>
        <?= hiddenFields(['p' => $page]) ?>
        <input aria-label="Start date" type="date" name="date" value="<?= $date ?>">
        <select aria-label="View" name="mode">
            <?= opts(['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'], $mode) ?>
        </select>
        <a class="btn light" href="?p=admin/calendar" title="Reset to this week">Clear</a>
        <noscript><button>Show</button></noscript>
    </form>
    <div class="inline" data-filter-links>
        <a class="btn light" href="<?= e(url($page, ['mode' => $mode, 'date' => shiftDate($start, "-1 $mode")])) ?>">
            <?= icon('chevron-left') ?> Previous
        </a>
        <a class="btn" href="<?= e(url($page, ['mode' => $mode, 'date' => today()])) ?>">Today</a>
        <a class="btn light" href="<?= e(url($page, ['mode' => $mode, 'date' => $end])) ?>">
            Next <?= icon('chevron-right') ?>
        </a>
    </div>
</div>
<div data-filter-results class="stack" aria-live="polite">
    <h2><?= match ($mode) {
        'day' => nice($start, 'l, M j, Y'),
        'month' => nice($start, 'F Y'),
        'week' => nice($start) . ' – ' . nice(end($days)),
    } ?></h2>
    <div class="inline calendar-key">
        <?php foreach (['available', 'pending', 'confirmed', 'checked-in', 'checked-out', 'maintenance'] as $status) {
            echo badge($status);
        } ?>
    </div>
    <div class="table calendar" tabindex="0" role="region" aria-label="Room availability by date">
        <table data-view="<?= $mode ?>">
            <thead><tr>
                <th>Room</th>
                <?php foreach ($days as $day): ?>
                    <th scope="col" <?= $day === today() ? 'aria-current="date"' : '' ?>>
                        <a href="?p=admin/calendar&mode=day&date=<?= $day ?>"><?= nice($day, 'D, M j') ?></a>
                    </th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php foreach (rows("SELECT * FROM rooms WHERE state<>'archived' ORDER BY number") as $b): ?>
                <tr>
                    <th scope="row"><?= e($b['number']) ?> <?= $b['is_private'] ? badge('private') : '' ?></th>
                    <?php foreach ($days as $day):
                        $item = $grid[$b['id']][$day] ?? null;
                    ?>
                        <td class="<?= $day === today() ? 'today-cell' : '' ?>">
                            <?php if ($item): ?>
                                <a class="calendar-stay" data-status="<?= e($item['status']) ?>"
                                   href="?p=admin/reservations&id=<?= $item['id'] ?>">
                                    <strong><?= e($item['guest_name']) ?></strong>
                                    <?= badge($item['status']) ?>
                                </a>
                            <?php else: ?>
                                <?php echo badge($b['state']); ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <h2>Arrivals &amp; Departures</h2>
    <div class="panel pad">
        <?php $count = 0; ?>
        <?php foreach ($days as $day): ?>
            <?php foreach ($events as $event): ?>
                <?php
                if ($event['arrival'] !== $day && $event['departure'] !== $day) {
                    continue;
                }
                $count++;
                ?>
                <div class="calendar-event line">
                    <b>
                        <time datetime="<?= $day ?>"><?= nice($day) ?></time>
                        <span aria-hidden="true">·</span>
                        <span><?= $event['arrival'] === $day ? 'Arrival' : 'Departure' ?></span>
                    </b>
                    <a href="?p=admin/reservations&id=<?= $event['id'] ?>">
                        <span><?= e($event['guest_name']) ?></span>
                        <span aria-hidden="true">·</span>
                        <span>Room <?= e($event['room_number']) ?></span>
                    </a>
                    <?= badge($event['status']) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (!$count): ?>
            <?= emptyState('No arrivals or departures.') ?>
        <?php endif; ?>
    </div>
</div>
