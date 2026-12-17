<?php
// index.html supplies the shared document and the homepage between its two page markers.
$template = file_get_contents(__DIR__ . '/../index.html');
$parts = explode('<!-- page -->', (string) $template, 3);
if (count($parts) !== 3) {
    throw new RuntimeException('index.html must contain two page markers.');
}
[$head, $homepage, $end] = $parts;

$portal = $admin || $customer;
$adminOverview = $page === 'admin/dashboard';
$home = $page === 'home' || $accountDialog;
$dining = in_array($page, ['kornerstone', 'kornerstone-order', 'admin/dining'], true);
$style = static fn (string $name): string => '<link rel="stylesheet" href="' . versionedAsset($name . '.css') . '">';
$script = static fn (string $name): string => '<script defer src="' . versionedAsset($name . '.js') . '"></script>';
$head = preg_replace_callback(
    '~public/assets/([a-z0-9./-]+)(?=")~i',
    static function (array $asset): string {
        $file = $asset[1];
        return preg_match('/\.(?:css|js)$/i', $file) ? versionedAsset($file) : 'assets/' . $file;
    },
    $head,
);
echo strtr($head, [
    '<title>Seventy Five Inn</title>' => '<title>' . e(($title ?? 'Welcome') . ' · ' . $h['name']) . '</title>',
    '<body>' => '<body data-today="' . today() . '">',
    '<!-- header -->' => '',
    '<!-- hero-preload -->' => $home || $page === 'rooms'
        ? '<link rel="preload" as="image" href="assets/images/hotel-lobby.webp">' : '',
    '<!-- portal-styles -->' => $portal ? $style('portal') . $style('admin') . $script('portal') : '',
    '<!-- dining-styles -->' => $dining ? $style('kornerstone') : '',
    '<!-- amenities-styles -->' => $home || $page === 'amenities' ? $style('amenities') : '',
    '<!-- about-styles -->' => $page === 'about' ? $style('about') : '',
    '<!-- rooms-styles -->' => $page === 'rooms' ? $style('rooms') : '',
    '<!-- staff-assets -->' => ($admin ? $style('staff') : '') . ($adminOverview ? $style('overview') . $script('overview') : ''),
    '<!-- home-scripts -->' => $home ? $script('amenities') : '',
    '<!-- dining-script -->' => $page === 'kornerstone' ? $script('kornerstone') : '',
]);
?>
    <?php require __DIR__ . '/partials/header.php'; ?>
    <?php require __DIR__ . '/partials/confirmation.php'; ?>

    <?php if (isset($_SESSION['flash'])):
        [$msg, $bad] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        ?>
        <div role="<?= $bad ? 'alert' : 'status' ?>" class="toast <?= $bad ? 'bad' : '' ?>">
            <?= icon($bad ? 'circle-alert' : 'circle-check') ?>
            <span><?= e($msg) ?></span>
            <button class="plain dismiss" aria-label="Dismiss" data-close><?= icon('x') ?></button>
        </div>
    <?php endif; ?>

    <?php if ($accountDialog): ?>
        <dialog id="sign-in" aria-labelledby="auth-title" open>
            <a class="dismiss" href="?p=home" aria-label="Close sign in"><?= icon('x') ?></a>
            <?= $dialog ?>
        </dialog>
    <?php endif; ?>

    <?php if ($portal): ?>
        <main class="portal<?= $admin ? ' staff' : '' ?><?= $adminOverview ? ' overview-workspace' : '' ?>">
            <?php sidebar($admin, $page, $user); ?>
            <section class="stack"><?= $body ?></section>
        </main>
    <?php elseif ($home): ?>
        <?= strtr($homepage, $accountDialog ? ['<main>' => '<main inert>'] + $homeSlots : $homeSlots) ?>
    <?php else: ?>
        <main><?= $body ?></main>
    <?php endif; ?>
    <?php if (!$portal): ?>
        <?php require __DIR__ . '/partials/footer.php'; ?>
    <?php endif; ?>
<?= $end ?>
