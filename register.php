<?php
// PAGE: Register | Who: everyone (new visitors) | Feature: register
require_once __DIR__ . '/includes/init.php';

$errors  = [];
$success = false;

if (posted()) {
    $name     = trim($_POST['name'] ?? '');
    $email    = normalize_email_address($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if ($name === '') $errors[] = 'Full name is required.';
    if (!valid_library_email($email)) {
        $errors[] = 'Use a lowercase email with letters, numbers, periods, @, and a dotted domain only.';
    }
    $password_length = input_character_count($password);
    if ($password_length < 4) $errors[] = 'Password must be at least 4 characters.';
    if ($password_length > 20) $errors[] = 'Password cannot be longer than 20 characters.';
    if (input_character_count($confirm) > 20) $errors[] = 'Confirmation cannot be longer than 20 characters.';
    if ($password !== $confirm) $errors[] = 'The two passwords do not match.';

    foreach ($users as $u) {
        if (normalize_email_address($u['email']) === $email) {
            $errors[] = 'This email is already registered.';
            break;
        }
    }

    if (!$errors) {
        $last_id = max(array_column($users, 'id'));
        $new_user = [
            'id' => $last_id + 1,
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => public_registration_role(),
            'status' => 'active',
        ];
        if (store_registered_user($new_user)) {
            $success = true;
            $user_storage = library_db() ? 'database' : 'session';
        } else {
            $errors[] = 'Could not save the account. Check that the users table is available and the email is not already in use.';
        }
    }
}

$page_title = 'Register';
include __DIR__ . '/includes/header.php';
?>
<h1>Create account</h1>

<?php if ($success): ?>
    <div class="alert alert-success">Account created<?= $user_storage === 'database' ? ' and saved to the library database' : ' for this session' ?>. New accounts get the <strong>member</strong> role.</div>
    <a class="btn" href="login.php">Go to log in</a>
<?php else: ?>
    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="register.php">
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" required value="<?= e($_POST['name'] ?? '') ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="254" pattern="[a-z0-9]+(\.[a-z0-9]+)*@[a-z0-9]+(\.[a-z0-9]+)+" title="Use lowercase letters, numbers, periods, @, and a dotted domain." oninput="this.value=this.value.toLowerCase()" required value="<?= e($email ?? normalize_email_address($_POST['email'] ?? '')) ?>">

        <label for="password">Password (4 to 20 characters)</label>
        <input type="password" id="password" name="password" minlength="4" maxlength="20" required>

        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" maxlength="20" required>

        <button type="submit">Register</button>
    </form>
    <div class="auth-links">Already have an account? <a href="login.php">Log in</a></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
