<?php /* VIEW: only displays. No SQL, no logic. */ ?>
<h1>Create account</h1>

<?php if ($success): ?>
    <div class="alert alert-success">Account created. You can log in now.</div>
    <a class="btn" href="login.php">Go to log in</a>
<?php else: ?>
    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="register.php">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label for="name">Full name</label>
        <input type="text" id="name" name="name" maxlength="100" required value="<?= e($name) ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="254" required value="<?= e($email) ?>">

        <label for="password">Password (4 to 20 characters)</label>
        <input type="password" id="password" name="password" minlength="4" maxlength="20" required>

        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" maxlength="20" required>

        <button type="submit">Register</button>
    </form>
    <div class="auth-links">Already have an account? <a href="login.php">Log in</a></div>
<?php endif; ?>
