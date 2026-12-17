<?php
// PAGE: Manage users | Who: admin | Feature: manage users
require_once __DIR__ . '/includes/init.php';
require_login(['admin']);

$notice = '';
if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'role')   $notice = 'Role changed (prototype).';
    if ($action === 'block')  $notice = 'User blocked (prototype).';
    if ($action === 'unblock')$notice = 'User unblocked (prototype).';
    if ($action === 'add')    $notice = 'User added (prototype).';
}

$page_title = 'Manage users';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>

<div class="table-wrap">
    <table>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <form method="post" action="manage_users.php" class="actions">
                        <input type="hidden" name="action" value="role">
                        <select name="role" style="width:auto">
                            <?php foreach (ROLES_LIST as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn-small btn-secondary" type="submit">Save</button>
                    </form>
                </td>
                <td><span class="badge st-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
                <td>
                    <form method="post" action="manage_users.php">
                        <?php if ($u['status'] === 'blocked'): ?>
                            <input type="hidden" name="action" value="unblock">
                            <button class="btn-small" type="submit">Unblock</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="block">
                            <button class="btn-small btn-danger" type="submit">Block</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="card form-card">
    <h2>Add a user</h2>
    <form method="post" action="manage_users.php">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div><label for="name">Full name</label><input type="text" id="name" name="name" required></div>
            <div><label for="email">Email</label><input type="email" id="email" name="email" required></div>
        </div>
        <label for="new_role">Role</label>
        <select id="new_role" name="role">
            <?php foreach (ROLES_LIST as $r): ?><option value="<?= $r ?>"><?= $r ?></option><?php endforeach; ?>
        </select>
        <button type="submit" style="margin-top:16px">Add user</button>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
