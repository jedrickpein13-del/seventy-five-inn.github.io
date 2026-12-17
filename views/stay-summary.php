<?php
// Shared by the initial booking page and every live quote.
$estimate = (bool) $check['issues'];
$price = quoteStay($c, $selection);
$later = $check['available'] < $selection['qty'] ? nextAvailableStay($c, $selection) : null;
$availability = array_column($choices, 'availability', 'id');
?>
    <div data-availability="<?= e(json_encode($availability)) ?>">
        <b><?= e($c['name']) ?></b>
        <small class="stay-dates"><?= e(stayText($selection)) ?></small>
        <div class="rate-formula">
            <?= money($c['rate']) ?> × <?= quantity($selection['qty'], 'room') ?> × <?= quantity(nights($selection), 'night') ?>
        </div>
        <?php breakdown($price, $estimate); ?>
        <?php if ($estimate): ?>
            <div class="stay-warning">
                <b>Estimate only · Adjust your stay to book</b>
                <?php foreach ($check['issues'] as $message): ?>
                    <p><?= e($message) ?></p>
                <?php endforeach; ?>
                <div class="stay-fixes">
                    <?php if ($check['suggested']): ?>
                        <button type="button" class="light" data-use-rooms="<?= $check['suggested'] ?>">
                            Use <?= quantity($check['suggested'], 'room') ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($later): ?>
                        <button
                            type="button"
                            class="light"
                            data-arrival="<?= $later['arrival'] ?>"
                            data-departure="<?= $later['departure'] ?>"
                        >
                            Use <?= nice($later['arrival'], 'M j') ?> – <?= nice($later['departure']) ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
