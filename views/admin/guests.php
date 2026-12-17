<?php
$title = 'Guests';
if (isset($_GET['id'])) {

    $id = numberInput($_GET['id']);
    $g = one('SELECT * FROM guests WHERE id=?', [$id]);
    ensure($g, 'Guest not found.');
    if ($post) {
        transaction(function () use ($g, $id) {
            $name = field($_POST['name'] ?? '');
            run('UPDATE guests SET name=?,email=?,phone=?,notes=? WHERE id=?', [
                $name,
                $g['user_id'] ? $g['email'] : emailInput($_POST['email'] ?? ''),
                phoneInput($_POST['phone'] ?? ''),
                field($_POST['notes'] ?? '', 1500, false),
                $id,
            ]);
            if ($g['user_id']) {
                run('UPDATE users SET name=? WHERE id=?', [$name, $g['user_id']]);
            }
            audit('guest.updated', (string) $id);
        });
        flash('Guest profile saved.');
        go($page, ['id' => $id]);
    }
?>
<div class="spread page-heading">
    <div>
        <a href="?p=admin/guests"><?= icon('arrow-left') ?> Guests</a>
        <h1><?= e($g['name']) ?></h1>
    </div>
    <a class="btn" href="?p=booking&new=1&guest_id=<?= $id ?>">
        <?= icon('calendar-plus') ?> Create Reservation
    </a>
</div>
<form method="post" class="panel pad stack">
    <?= csrf() ?>
    <h2><?= icon('user-round') ?> Contact details</h2>
    <div class="contact-fields">
        <?php foreach (['name', 'phone', 'email'] as $k): ?>
            <label>
                <?= ucfirst($k) ?>
                <input
                    required
                    name="<?= $k ?>"
                    value="<?= e($g[$k]) ?>"
                    <?= $k === 'email' && $g['user_id'] ? 'readonly' : '' ?>
                >
            </label>
        <?php endforeach; ?>
    </div>
    <?php if ($g['user_id']): ?>
        <small>The email address is linked to the guest’s account.</small>
    <?php endif; ?>
    <label>
        Staff notes
        <textarea name="notes" maxlength="1500"><?= e($g['notes']) ?></textarea>
    </label>
    <button>Save Guest</button>
</form>
<h2>Reservation History</h2>
<?php
    historyTable(rows(RES_SQL . ' WHERE guest_id=? ORDER BY arrival DESC', [$id]), true);
    return;

}
$q = field($_GET['q'] ?? '', 100, false);
$guests = rows(
    'SELECT g.*,(SELECT COUNT(*)
     FROM reservations r
     WHERE r.guest_id=g.id) bookings
     FROM guests g
     WHERE g.name LIKE ? OR g.email LIKE ?
     ORDER BY name',
    ["%$q%", "%$q%"],
);
?>
<div class="page-heading">
    <h1>Guests</h1>
    <p>Select a guest to update contact details, read staff notes or book another stay.</p>
</div>
<form class="inline filters" data-auto-filter>
    <input type="hidden" name="p" value="admin/guests">
    <label>
        Name or email
        <input type="search" maxlength="100" name="q" placeholder="Search guests by name or email" value="<?= e($q) ?>">
    </label>
    <a class="btn light" href="?p=admin/guests"><?= icon('rotate-ccw') ?> Clear</a>
    <noscript><button>Search</button></noscript>
</form>
<div data-filter-results class="guest-results stack" aria-live="polite">
    <?php recordHeading('Guest directory', $guests); ?>
    <?php if ($guests): ?>
        <div class="table records">
            <table>
                <thead><tr>
                    <th>Guest</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Bookings</th>
                </tr></thead>
                <tbody>
                <?php foreach ($guests as $g): ?>
                    <tr>
                        <td data-label="Guest">
                            <a class="guest-link" href="?p=admin/guests&id=<?= $g['id'] ?>">
                                <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($g['name'], 0, 1))) ?></span>
                                <?= e($g['name']) ?>
                            </a>
                        </td>
                        <td data-label="Email"><?= e($g['email']) ?></td>
                        <td data-label="Contact"><?= e($g['phone'] ?: '—') ?></td>
                        <td data-label="Bookings"><b><?= $g['bookings'] ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?= emptyState('No guests found.') ?>
    <?php endif; ?>
</div>
