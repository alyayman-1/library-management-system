<?php /* VIEW: only displays. No SQL, no logic. */ ?>
<h1>Welcome back</h1>
<p class="auth-intro">Log in to your account</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="254" placeholder="you@example.com" required value="<?= e($email) ?>">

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
