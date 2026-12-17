<?php
$title = 'Rooms & Suites';
$s = stay($_GET);
$priceLimit = 99999999;
$prices = ['min' => 0, 'max' => $priceLimit];
foreach ($prices as $name => $default) {
    $price = $_GET[$name] ?? '';
    $prices[$name] = numberInput($price === '' ? $default : $price, 0, $priceLimit);
}
$capacity = numberInput($_GET['capacity'] ?? 1, 1, 12);
$cats = array_column(
    rows(
        "SELECT *
         FROM room_categories
         WHERE is_private=0 AND EXISTS(SELECT 1
         FROM rooms b
         WHERE b.category_id=room_categories.id AND b.state<>'archived' AND b.is_private=0)",
    ),
    'name',
    'id',
);
$sort = field($_GET['sort'] ?? 'low', 20);
$orders = [
    'low' => ['rate', 'Price: Low to High'],
    'high' => ['rate DESC', 'Price: High to Low'],
    'name' => ['name', 'Room category'],
];
$types = (array) ($_GET['type'] ?? []);
$features = (array) ($_GET['features'] ?? []);
foreach ([...$types, ...$features] as $filter) {
    numberInput($filter);
}
$all = isset($_GET['all']);
$saved = isset($_GET['saved']);
$results = [];
foreach (
    rows(
        'SELECT id FROM room_categories WHERE rate BETWEEN ? AND ? AND capacity>=? ORDER BY ' .
            ($orders[$sort][0] ?? $orders['low'][0]),
        [$prices['min'], $prices['max'], $capacity],
    )
    as $row
) {
    $id = $row['id'];
    if (!isset($cats[$id]) || ($types && !in_array($id, $types))) {
        continue;
    }
    $c = category($id);
    if (array_diff($features, array_keys($c['amenities']))) {
        continue;
    }
    $c['free'] = fits($c, $s);
    if ($all || $c['free']) {
        $results[] = $c;
    }
}
if ($roomResultsOnly) {
    require __DIR__ . '/partials/room-results.php';
    return;
}
?>
<section class="rooms-page" aria-labelledby="rooms-title">
    <div class="rooms-hero">
        <div class="wrap">
            <div class="rooms-crumb">
                <a href="?p=home">Home</a>
                <?= icon('chevron-right') ?>
                <span aria-current="page">Rooms &amp; Suites</span>
            </div>
            <h1 id="rooms-title">Rooms &amp; Suites</h1>
            <p>Compare nightly rates and availability for your dates.</p>
        </div>
    </div>
    <div class="wrap rooms-content">
        <?php searchBar($s); ?>
        <div class="listing">
            <form class="panel rooms-filters" id="filters" data-auto-filter>
                <?= hiddenFields(['p' => 'rooms'] + $s) ?>
                <button
                    type="button"
                    class="plain filter-toggle"
                    data-menu="filter-options"
                    aria-controls="filter-options"
                    aria-expanded="false"
                    hidden
                >
                    <span><?= icon('sliders-horizontal') ?> Filters</span>
                    <?= icon('chevron-down') ?>
                </button>
                <div id="filter-options">
                    <div class="rooms-filter-fields stack">
                        <h2><?= icon('sliders-horizontal') ?> Filters</h2>
                        <div class="rooms-filter-group" role="group" aria-labelledby="room-price-label">
                            <b id="room-price-label">Nightly price (₱)</b>
                            <div class="pair">
                                <?php foreach (['min' => ['Minimum', 0], 'max' => ['Maximum', $priceLimit]] as $name => [$label, $default]): ?>
                                    <input name="<?= $name ?>" type="number" min="0" aria-label="<?= $label ?> price"
                                        placeholder="<?= substr($label, 0, 3) ?>" value="<?= $prices[$name] === $default ? '' : $prices[$name] ?>">
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php foreach (
                            [
                                'type' => ['Room type', $cats, $types],
                                'features' => [
                                    'Amenities',
                                    array_column(rows('SELECT * FROM amenities'), 'name', 'id'),
                                    $features,
                                ],
                            ]
                            as $key => [$label, $options, $selected]
                        ):
                            if (!$options) {
                                continue;
                            }
                            ?>
                            <fieldset>
                                <legend><?= $label ?></legend>
                                <?php foreach ($options as $v => $name): ?>
                                    <label class="check">
                                        <input
                                            type="checkbox"
                                            name="<?= $key ?>[]"
                                            value="<?= $v ?>"
                                            <?= in_array($v, $selected) ? 'checked' : '' ?>
                                        >
                                        <?= e($name) ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endforeach; ?>
                        <label>
                            Minimum capacity
                            <select name="capacity"><?= opts(
                                array_combine(range(1, 12), range(1, 12)),
                                $capacity,
                            ) ?></select>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="all" <?= $all ? 'checked' : '' ?>>
                            Include unavailable
                        </label>
                        <a class="btn light" data-filter-link href="<?= e(url('rooms', $s)) ?>">
                            Reset filters
                        </a>
                        <noscript><button type="submit">Apply Filters</button></noscript>
                    </div>
                </div>
            </form>
            <div class="rooms-results">
                <div class="rooms-toolbar">
                    <div class="inline">
                        <b data-found aria-live="polite"><?= quantity(
                            count($results),
                            'room type',
                        ) ?> found</b>
                        <button
                            type="button"
                            class="plain saved-toggle"
                            data-saved
                            aria-pressed="<?= $saved ? 'true' : 'false' ?>"
                            hidden
                        >
                            <?= icon('heart') ?> Saved
                            <span>0</span>
                        </button>
                        <input
                            type="hidden"
                            name="saved"
                            value="1"
                            form="filters"
                            <?= $saved ? '' : 'disabled' ?>
                        >
                    </div>
                    <label class="inline rooms-sort">
                        <span>Sort by</span>
                        <select form="filters" name="sort" aria-label="Sort by">
                            <?= opts(array_map(static fn (array $order): string => $order[1], $orders), $sort) ?>
                        </select>
                    </label>
                </div>
                <p class="empty" data-saved-empty hidden>
                    No saved rooms match this search. Turn off Saved to see all matches.
                </p>
                <p class="bad notice" role="status" data-save-error hidden>
                    <?= icon(
                        'circle-alert',
                    ) ?>Couldn’t update saved rooms. Check your browser’s storage settings.
                </p>
                <?php require __DIR__ . '/partials/room-results.php'; ?>
            </div>
        </div>
    </div>
</section>
