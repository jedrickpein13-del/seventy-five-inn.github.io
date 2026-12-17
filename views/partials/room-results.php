<div
    data-room-results
    data-filter-results
    data-room-count="<?= count($results) ?>"
    data-room-reset="<?= e(url('rooms', $s)) ?>"
>
    <?php
    if (!$results) {
        echo emptyState('No rooms match. Try different dates or clear the filters.');
    }
    foreach ($results as $index => $c):
        $params = ['id' => $c['id']] + $s; ?>
        <article class="listing-row">
            <div class="listing-photo">
                <a
                    href="<?= e(url('details', $params)) ?>"
                    aria-label="View <?= e($c['name']) ?>"
                >
                    <img
                        src="<?= e($c['image']) ?>"
                        alt=""
                        decoding="async"
                        loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                    >
                </a>
                <button
                    type="button"
                    class="plain"
                    hidden
                    data-favorite="<?= $c['id'] ?>"
                    aria-label="Save <?= e($c['name']) ?> on this device"
                    aria-pressed="false"
                >
                    <?= icon('heart') ?>
                </button>
            </div>
            <div class="rooms-card-body">
                <div class="rooms-card-heading">
                    <h2><?= e($c['name']) ?></h2>
                    <?= badge($c['free'] ? 'available' : 'unavailable') ?>
                </div>
                <?= specs($c) ?>
                <?php if ($c['description'] !== ''): ?>
                    <p><?= e($c['description']) ?></p>
                <?php endif; ?>
                <?php if ($c['amenities']): ?>
                    <small><?= e(
                        implode(' · ', array_slice($c['amenities'], 0, 4)),
                    ) ?></small>
                <?php endif; ?>
                <div class="rooms-card-footer">
                    <span class="rooms-rate">
                        <b class="price"><?= money($c['rate']) ?></b>
                        / night
                    </span>
                    <div class="rooms-card-actions">
                        <a class="btn light" href="<?= e(url('details', $params)) ?>">
                            View details <?= icon('arrow-right') ?>
                        </a>
                        <?php if ($c['free']): ?>
                            <a class="btn" href="<?= e(
                                url('booking', $params),
                            ) ?>">Book now</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </article>
    <?php
    endforeach;
    ?>
</div>
