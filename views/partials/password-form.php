<form class="panel pad stack" method="post">
    <?= csrf() ?>
    <h3>Change Password</h3>
    <label>
        Current password
        <input name="current" type="password" required>
    </label>
    <label>
        New password
        <input name="password" type="password" minlength="12" maxlength="72" required>
    </label>
    <label>
        Confirm password
        <input name="confirm" type="password" required>
    </label>
    <button name="changePassword">Save and Sign Out</button>
</form>
