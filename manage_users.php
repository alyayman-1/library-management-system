<?php
// PAGE: Manage users | Who: admin | Feature: user management
require_once __DIR__ . '/includes/init.php';
require_login(['admin', 'lib_director']);

$notice = '';
$errors = [];
$users = array_values($users);
if (posted()) {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['user_id'] ?? 0);
    $index = null;
    foreach ($users as $key => $candidate) if ((int) $candidate['id'] === $id) { $index = $key; break; }
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = normalize_email_address($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role = $_POST['role'] ?? 'member';
        if ($name === '') $errors[] = 'Name is required.';
        if (!valid_library_email($email)) $errors[] = 'Enter a valid email address.';
        if (input_character_count($password) < 4 || input_character_count($password) > 20) $errors[] = 'Password must be 4 to 20 characters.';
        foreach ($users as $existing) if (normalize_email_address($existing['email']) === $email) { $errors[] = 'That email is already in use.'; break; }
        if (!in_array($role, ROLES_LIST, true)) $errors[] = 'Choose a valid role.';
        if (!$errors) {
            $next_id = $users ? max(array_column($users, 'id')) + 1 : 1;
            $users[] = ['id'=>$next_id,'name'=>$name,'email'=>$email,'password_hash'=>password_hash($password, PASSWORD_DEFAULT),'role'=>$role,'status'=>'active'];
            $message = user_save_message(save_users($users), 'User added');
            if ($message === null) $errors[] = 'The database could not save this user. Check the database schema and try again.';
            else $notice = $message;
        }
    } elseif ($index === null) {
        $errors[] = 'User not found. Refresh and try again.';
    } elseif (!can_manage_user(current_user(), $users[$index])) {
        if ($users[$index]['role'] === 'lib_director') $errors[] = 'Library Director accounts cannot be managed by another user.';
        elseif ($users[$index]['role'] === 'admin' && current_user()['role'] !== 'lib_director') $errors[] = 'Admins cannot manage other admin accounts.';
        else $errors[] = 'You cannot manage your own account here.';
    } elseif ($action === 'role') {
        $role = $_POST['role'] ?? '';
        if (!in_array($role, ROLES_LIST, true)) $errors[] = 'Choose a valid role.';
        else {
            $users[$index]['role'] = $role;
            $message = user_save_message(save_users($users), 'Role updated');
            if ($message === null) $errors[] = 'The database could not save this role change.';
            else $notice = $message;
        }
    } elseif ($action === 'block' || $action === 'unblock') {
        $users[$index]['status'] = $action === 'block' ? 'blocked' : 'active';
        $message = user_save_message(save_users($users), $action === 'block' ? 'User blocked' : 'User unblocked');
        if ($message === null) $errors[] = 'The database could not save this account status change.';
        else $notice = $message;
    } else $errors[] = 'Unknown action.';
}

$page_title = 'Manage users';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($users as $u): ?><tr>
        <td><?= (int)$u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td>
        <td><?php if (can_manage_user(current_user(), $u)): ?><form method="post" class="actions"><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
            <select name="role" style="width:auto"><?php foreach (ROLES_LIST as $r): ?><option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r === 'lib_director' ? 'Library Director' : e(ucfirst($r)) ?></option><?php endforeach; ?></select>
            <button class="btn-small btn-secondary" type="submit">Save</button></form><?php else: ?><?= $u['role'] === 'lib_director' ? 'Library Director (protected)' : e(ucfirst($u['role'])) ?><?php endif; ?></td>
        <td><span class="badge st-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td><td>
        <?php if (can_manage_user(current_user(), $u)): ?><form method="post"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="<?= $u['status'] === 'blocked' ? 'unblock' : 'block' ?>"><button class="btn-small <?= $u['status'] === 'blocked' ? '' : 'btn-danger' ?>" type="submit"><?= $u['status'] === 'blocked' ? 'Unblock' : 'Block' ?></button></form><?php else: ?><?= $u['role'] === 'lib_director' || ($u['role'] === 'admin' && current_user()['role'] === 'admin') ? 'Protected account' : 'Current account' ?><?php endif; ?></td>
    </tr><?php endforeach; ?>
</table></div>
<div class="card form-card"><h2>Add a user</h2><form method="post"><input type="hidden" name="action" value="add">
    <div class="form-row"><div><label for="name">Full name</label><input type="text" id="name" name="name" maxlength="100" required></div><div><label for="email">Email</label><input type="email" id="email" name="email" maxlength="254" required></div></div>
    <label for="password">Temporary password (4 to 20 characters)</label><input type="password" id="password" name="password" minlength="4" maxlength="20" required>
    <label for="new_role">Role</label><select id="new_role" name="role"><?php foreach (ROLES_LIST as $r): ?><option value="<?= e($r) ?>" <?= $r === 'member' ? 'selected' : '' ?>><?= $r === 'lib_director' ? 'Library Director' : e(ucfirst($r)) ?></option><?php endforeach; ?></select>
    <button type="submit" style="margin-top:16px">Add user</button></form></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
