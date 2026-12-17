<?php
// Keep returning members on their dashboard; show the welcome page to visitors.
session_start();
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover, borrow, and reserve books with Folio Library.">
    <title>Welcome | Folio Library</title>
    <link rel="icon" href="assets/folio.svg">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
    <link rel="stylesheet" href="assets/controls.css?v=<?= filemtime(__DIR__ . '/assets/controls.css') ?>">
    <script src="assets/theme.js?v=<?= filemtime(__DIR__ . '/assets/theme.js') ?>"></script>
    <style>
        .landing { min-height:100vh; background:radial-gradient(ellipse at 75% 10%,#edce9355,transparent 35%),var(--paper); }
        .landing-nav { display:flex; align-items:center; justify-content:space-between; gap:20px; padding:20px max(5%,calc((100% - 1200px)/2)); }
        .landing-nav .brand { color:var(--accent-text); padding:0; }
        .landing-actions { display:flex; align-items:center; gap:12px; }
        .landing-hero { width:min(1200px,90%); margin:auto; min-height:68vh; display:grid; grid-template-columns:1.1fr .9fr; align-items:center; gap:40px; padding:55px 0 75px; }
        .landing-copy h1 { max-width:680px; font-size:clamp(42px,6vw,72px); line-height:1.04; margin:14px 0 22px; }
        .landing-copy p { max-width:570px; color:var(--muted); font-size:18px; margin:0 0 28px; }
        .landing-cta { display:flex; flex-wrap:wrap; gap:12px; }
        .landing-art { width:100%; max-height:390px; }
        .landing-highlights { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; width:min(1200px,90%); margin:0 auto 45px; }
        .landing-highlights .card { margin:0; }
        .landing-highlights h2 { font-size:21px; margin-bottom:8px; }
        .landing-highlights p { color:var(--muted); margin:0; }
        .landing-highlights a { display:inline-block; margin-top:14px; color:var(--primary); font-weight:700; text-decoration:none; }
        .landing-highlights a:hover { text-decoration:underline; }
        .landing-footer { text-align:center; padding:20px; color:var(--muted); font-size:13px; }
        @media(max-width:760px) { .landing-hero { grid-template-columns:1fr; gap:12px; padding:50px 0; }.landing-art { max-height:250px; }.landing-highlights { grid-template-columns:1fr; }.landing-nav { padding:16px 5%; } }
    </style>
</head>
<body>
<div class="landing">
    <header class="landing-nav">
        <a class="brand" href="index.php"><img src="assets/folio.svg" alt="" width="39" height="39">Folio</a>
        <div class="landing-actions">
            <div class="theme-switch" role="group" aria-label="Color theme"></div>
            <a class="btn btn-secondary" href="login.php">Log in</a>
        </div>
    </header>
    <main>
        <section class="landing-hero">
            <div class="landing-copy">
                <div class="eyebrow">Your library, all in one place</div>
                <h1>Find your next favorite book.</h1>
                <p>Explore the collection, reserve a book, and keep track of your loans with Folio Library.</p>
                <div class="landing-cta">
                    <a class="btn" href="register.php">Sign up</a>
                </div>
            </div>
            <img class="landing-art" src="assets/reading.svg" alt="A reader enjoying a book">
        </section>
        <section class="landing-highlights" aria-label="Library features">
            <article class="card"><h2>Browse books</h2><p>Search the collection by title, author, or ISBN.</p><a href="browse.php">Browse the catalog →</a></article>
            <article class="card"><h2>Reserve a book</h2><p>Place a reservation and follow its status.</p></article>
            <article class="card"><h2>Manage your loans</h2><p>See due dates and keep your reading on track.</p></article>
        </section>
    </main>
    <footer class="landing-footer">Folio Library · A calmer way to keep reading</footer>
</div>
</body>
</html>
