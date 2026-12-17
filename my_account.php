<?php
// PAGE: My account | Who: member | Feature: my account
require_once __DIR__ . '/includes/init.php';
require_login(['member']);

$user   = current_user();
$errors = [];
$ok     = false;

if (posted()) {
    $name = trim($_POST['name'] ?? '');
    $email = normalize_email_address($_POST['email'] ?? '');
    $new  = $_POST['new_password'] ?? '';
    if ($name === '')                       $errors[] = 'Name cannot be empty.';
    if (!valid_library_email($email)) $errors[] = 'Enter a valid email address.';
    foreach ($users as $candidate) if ((int)$candidate['id'] !== (int)$user['id'] && normalize_email_address($candidate['email']) === $email) { $errors[] = 'That email is already in use.'; break; }
    if ($new !== '' && input_character_count($new) < 4)    $errors[] = 'New password must be at least 4 characters.';
    if (input_character_count($new) > 20)               $errors[] = 'New password cannot be longer than 20 characters.';
    if (!$errors) {
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        foreach ($users as &$candidate) {
            if ((int)$candidate['id'] !== (int)$user['id']) continue;
            $candidate['name'] = $name;
            $candidate['email'] = $email;
            if ($new !== '') $candidate['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        }
        unset($candidate);
        save_users($users);
        $user = current_user();
        $ok   = true;
    }
}

$my_loans = array_filter($loans, fn($l) => $l['user_id'] === $user['id']);
$my_owed  = array_sum(array_map(fn($f) => ($f['user_id'] === $user['id'] && $f['status'] === 'unpaid') ? $f['amount'] : 0, $fines));

$page_title = 'My account';
include __DIR__ . '/includes/header.php';
?>
<?php if ($ok): ?><div class="alert alert-success">Account updated (prototype).</div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>My details</h2>
        <form method="post" action="my_account.php">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" required value="<?= e($user['name']) ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="254" required value="<?= e($user['email']) ?>">
            <label for="new_password">New password <span class="help">(leave empty to keep it)</span></label>
            <input type="password" id="new_password" name="new_password" minlength="4" maxlength="20">
            <button type="submit" style="margin-top:16px">Save changes</button>
        </form>
    </div>
    <div class="card">
        <h2>Summary</h2>
        <p>Books borrowed so far: <strong><?= count($my_loans) ?></strong></p>
        <p>Fines to pay: <strong><?= number_format($my_owed, 2) ?> EGP</strong></p>
        <div class="actions">
            <a class="btn btn-secondary" href="my_loans.php">My loans</a>
            <a class="btn btn-secondary" href="fines.php">Pay fines</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
