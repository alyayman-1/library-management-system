<?php
session_start();
if (!empty($_SESSION['user'])) {
    header('Location: search.php');
    exit;
}

$query = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$books = [];
$error = '';

try {
    $dsn = getenv('LIBRARY_DSN') ?: 'mysql:host=127.0.0.1;dbname=library_db;charset=utf8mb4';
    $user = getenv('LIBRARY_USER') ?: 'root';
    $password = getenv('LIBRARY_PASSWORD') ?: '';
    $db = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $needle = '%' . $query . '%';
    $statement = $db->prepare('SELECT title, author, isbn, available_copies FROM books
        WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?
        ORDER BY title LIMIT 100');
    $statement->execute([$needle, $needle, $needle]);
    $books = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $error = 'The catalog is temporarily unavailable. Please try again later.';
}

function browse_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Browse books | Folio Library</title>
    <link rel="icon" href="assets/folio.svg">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
    <link rel="stylesheet" href="assets/controls.css?v=<?= filemtime(__DIR__ . '/assets/controls.css') ?>">
    <script src="assets/theme.js?v=<?= filemtime(__DIR__ . '/assets/theme.js') ?>"></script>
    <style>
        .browse-page { min-height:100vh; background:var(--paper); }
        .browse-nav { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px max(5%,calc((100% - 1100px)/2)); background:var(--surface); border-bottom:1px solid var(--line); }
        .browse-home { display:flex; align-items:center; gap:12px; }
        .browse-nav .brand { color:var(--accent-text); padding:0; text-decoration:none; }
        .browse-actions { display:flex; align-items:center; gap:12px; }
        .browse-content { width:min(1100px,90%); margin:auto; padding:48px 0 70px; }
        .browse-content h1 { margin-bottom:10px; color:var(--accent-text); }
        .browse-intro { color:var(--muted); margin:0 0 25px; }
        .browse-search { display:flex; gap:10px; margin-bottom:24px; }
        .browse-search input { flex:1; }
        .browse-books { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr)); gap:16px; }
        .browse-book { background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:20px; }
        .browse-book h2 { color:var(--accent-text); font:normal 22px/1.25 var(--serif); margin:0 0 8px; }
        .browse-book p { color:var(--muted); margin:5px 0; }
        .browse-footer { text-align:center; padding:20px; color:var(--muted); font-size:13px; }
        @media(max-width:600px) { .browse-nav { padding:14px 5%; }.browse-search { flex-direction:column; }.browse-search .btn { width:100%; } }
    </style>
</head>
<body>
<div class="browse-page">
    <header class="browse-nav">
        <div class="browse-home">
            <a class="page-back" href="index.php" aria-label="Back to main page" title="Back to main page">←</a>
            <a class="brand" href="index.php" aria-label="Folio Library home"><img src="assets/folio.svg" alt="" width="39" height="39">Folio</a>
        </div>
        <div class="browse-actions">
            <div class="theme-switch" role="group" aria-label="Color theme"></div>
            <a class="btn btn-secondary" href="login.php">Log in</a>
        </div>
    </header>
    <main class="browse-content">
        <h1>Browse books</h1>
        <p class="browse-intro">Search the library catalog. Sign up to reserve books and manage your loans.</p>
        <form class="browse-search" method="get" action="browse.php">
            <input type="search" name="q" value="<?= browse_e($query) ?>" placeholder="Search by title, author, or ISBN" aria-label="Search books">
            <button class="btn" type="submit">Search</button>
        </form>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= browse_e($error) ?></div>
        <?php elseif (!$books): ?>
            <div class="alert alert-info">No books found. Try another search.</div>
        <?php else: ?>
            <section class="browse-books" aria-label="Books in the catalog">
                <?php foreach ($books as $book): ?>
                    <article class="browse-book">
                        <h2><?= browse_e($book['title']) ?></h2>
                        <p>By <?= browse_e($book['author']) ?></p>
                        <p>ISBN <?= browse_e($book['isbn']) ?></p>
                        <p><?= (int)$book['available_copies'] ?> available</p>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
    <footer class="browse-footer"><a href="index.php">Back to Folio Library</a></footer>
</div>
</body>
</html>
