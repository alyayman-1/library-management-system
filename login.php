<?php
// PAGE: Login  | Who: everyone | Feature: log in
require_once __DIR__ . '/includes/init.php';

$error = '';

if (posted()) {
    $email    = normalize_email_address($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (!valid_library_email($email)) {
        $error = 'Enter an email using lowercase letters, numbers, periods, @, and a dotted domain.';
    } elseif (input_character_count($password) > 20) {
        $error = 'Password cannot be longer than 20 characters.';
    } else {
        foreach ($users as $u) {
            $email_matches = normalize_email_address($u['email']) === $email;
            if (isset($u['password_hash'])) {
                $password_matches = password_verify($password, $u['password_hash']);
            } else {
                $password_matches = isset($u['password']) && hash_equals((string) $u['password'], $password);
            }

            if ($email_matches && $password_matches) {
                if ($u['status'] === 'blocked') {
                    $error = 'This account is blocked. Please contact the library.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
                    header('Location: dashboard.php');
                    exit;
                }
                break;
            }
        }
        if ($error === '') $error = 'Wrong email or password.';
    }
}

$page_title = 'Log in';
include __DIR__ . '/includes/header.php';
?>
<h1>Library System</h1>
<p style="text-align:center;color:#6b7785;margin-top:-10px;">Log in to your account</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="login.php">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="254" pattern="[a-z0-9]+(\.[a-z0-9]+)*@[a-z0-9]+(\.[a-z0-9]+)+" title="Use lowercase letters, numbers, periods, @, and a dotted domain." oninput="this.value=this.value.toLowerCase()" placeholder="you@example.com" required value="<?= e(normalize_email_address($_POST['email'] ?? '')) ?>">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" maxlength="20" required>

    <button type="submit">Log in</button>
</form>

<div class="auth-links">No account yet? <a href="register.php">Register</a></div>

<div class="demo-box">
    <strong>Demo accounts</strong> (password <code>1234</code>)<br>
    admin@library.test<br>
    librarian@library.test<br>
    member@library.test<br>
    director@library.test (Library Director)
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
