<form class="search stay-search panel" action="" method="get" data-auto-filter>
    <input type="hidden" name="p" value="rooms">
    <?php searchFields($s); ?>
    <a
        class="stay-reset"
        aria-label="Reset stay"
        title="Reset stay"
        href="<?= e(url($destination)) ?>"
        data-stay-defaults="<?= e(json_encode(stay([]))) ?>"
    >
        <?= icon('rotate-ccw') ?>
    </a>
    <button class="stay-submit" type="submit"><?= icon('search') ?> Find rooms</button>
</form>
