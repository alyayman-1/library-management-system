<?php
require_once __DIR__ . '/init.php';
$user = current_user();
$page_title = $page_title ?? 'Library System';
$current = basename($_SERVER['SCRIPT_NAME']);
$icons = [
    'dashboard.php'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'books.php'=>'M3 4v16M7 4v16M12 6v14M16 4l5 16',
    'manage_users.php'=>'M15 20v-2a6 5 0 0 0-12 0v2M5 7a4 4 0 1 0 8 0 4 4 0 1 0-8 0M17 4q6 3 0 7M18 14q4 1 3 6',
    'fines.php'=>'M3 5h17v15H3zM3 9h17M14 13h7v4h-7z',
    'reports.php'=>'M3 3v18h18M8 16v-4M13 16V5M18 16V9',
    'checkout.php'=>'M3 4h10v16H3zM9 12h13m-4-4 4 4-4 4',
    'return.php'=>'M9 4 3 10l6 6M3 10h11q7 0 7 10',
    'reservations.php'=>'M6 3h12v18l-6-4-6 4z',
    'search.php'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
    'interlibrary.php'=>'M3 7h18l-4-4M21 17H3l4 4',
    'renew.php'=>'M20 9a8 8 0 1 0 0 6M20 3v6h-6',
    'my_account.php'=>'M8 7a4 4 0 1 0 8 0 4 4 0 1 0-8 0M4 21a8 7 0 0 1 16 0',
    'logout.php'=>'M10 3H3v18h7M10 12h11m-4-4 4 4-4 4',
];
$brand = '<span class="brand"><img src="assets/folio.svg" alt="" width="39" height="39">Folio</span>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Folio Library</title>
    <link rel="icon" href="assets/folio.svg">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>">
    <link rel="stylesheet" href="assets/controls.css?v=<?= filemtime(__DIR__.'/../assets/controls.css') ?>">
    <script src="assets/theme.js?v=<?= filemtime(__DIR__.'/../assets/theme.js') ?>"></script>
</head>
<body class="<?= $user ? 'app' : 'auth' ?>">
<?php if ($user): ?>
<div class="layout">
    <nav class="sidebar" aria-label="Main menu">
        <a class="home" href="dashboard.php"><?= $brand ?></a>
        <div class="nav-title">Library menu</div>
        <ul>
        <?php foreach (array_merge(menu_for($user['role']), [['Log out','logout.php']]) as [$label,$file]):
            $active = $current === $file || in_array($current, menu_family()[$file] ?? [], true);
        ?>
            <li class="<?= $file==='logout.php' ? 'menu-logout' : '' ?>">
                <a href="<?= e($file) ?>" <?= $active ? 'class="active" aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icons[$file] ?? 'M5 3h14v18H5zM9 8h6M9 12h6M9 16h4' ?>"/></svg>
                    <?= e($label) ?>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>
    </nav>
    <div class="main-wrapper">
        <header class="topbar">
            <a class="page-back" href="index.php" aria-label="Back to main page" title="Back to main page">←</a>
            <span class="section-name">Folio Library</span>
            <div class="theme-switch" role="group" aria-label="Color theme"></div>
            <div class="profile-card">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'],0,1))) ?></span>
                <div><strong><?= e($user['name']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small></div>
            </div>
        </header>
        <main class="content">
            <?php if ($current !== 'dashboard.php'): ?><h1><?= e($page_title) ?></h1><?php endif; ?>
<?php else: ?>
<div class="auth-shell">
    <aside class="cover"><a class="cover-home" href="index.php" aria-label="Folio Library home"><?= $brand ?></a><div class="cover-title">Folio Library</div><img src="assets/reading.svg" alt=""></aside>
    <main class="auth-box">
        <div class="auth-toolbar">
            <a class="page-back" href="index.php" aria-label="Back to main page" title="Back to main page">←</a>
            <div class="theme-switch" role="group" aria-label="Color theme"></div>
        </div>
<?php endif; ?>
