<?php
/**
 * header.php - top of every page.
 * Set $page_title before including it. Draws the top bar and the role menu.
 */
require_once __DIR__ . '/init.php';

$user       = current_user();
$page_title = $page_title ?? 'Library System';
$current    = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Library System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $user ? 'app' : 'auth' ?>">

<?php if ($user): ?>
    <header class="topbar">
        <div class="brand">Library System</div>
        <div class="who">
            <?= e($user['name']) ?>
            <span class="badge role-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
            <a class="logout" href="logout.php">Log out</a>
        </div>
    </header>

    <div class="layout">
        <nav class="sidebar" aria-label="Main menu">
            <ul>
                <?php foreach (menu_for($user['role']) as [$label, $file, $feature]): ?>
                    <?php
                    $family = menu_family()[$file] ?? [];
                    $active = ($current === $file || in_array($current, $family, true));
                    ?>
                    <li>
                        <a href="<?= e($file) ?>" class="<?= $active ? 'active' : '' ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="menu-logout"><a href="logout.php">Log out</a></li>
            </ul>
        </nav>

        <main class="content">
            <h1><?= e($page_title) ?></h1>
<?php else: ?>
    <main class="auth-box">
<?php endif; ?>
