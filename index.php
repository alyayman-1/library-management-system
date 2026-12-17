<?php
// Entry point: send everyone to the login page (or dashboard if already logged in).
require_once __DIR__ . '/includes/init.php';
header('Location: ' . (current_user() ? 'dashboard.php' : 'login.php'));
exit;
