<?php
// PAGE: Add / Edit book | Who: admin | Feature: manage books
require_once __DIR__ . '/includes/init.php';
require_login(['admin']);

$id   = (int)($_GET['id'] ?? 0);
$book = $id ? find_by_id($books, $id) : null;   // null = adding a new book
$edit = $book !== null;

$errors  = [];
$success = false;

if (posted()) {
    $title  = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn   = trim($_POST['isbn'] ?? '');
    $total  = (int)($_POST['total_copies'] ?? 0);
    $avail  = (int)($_POST['available_copies'] ?? 0);

    if ($title === '' || $author === '')  $errors[] = 'Title and author are required.';
    if (!preg_match('/^\d{10}(\d{3})?$/', $isbn)) $errors[] = 'ISBN must be 10 or 13 digits.';
    if ($total < 1)                       $errors[] = 'Total copies must be at least 1.';
    if ($avail < 0 || $avail > $total)    $errors[] = 'Available copies must be between 0 and total copies.';

    $success = !$errors;   // real version: INSERT or UPDATE in the books table
}

$v = fn($field) => e($_POST[$field] ?? ($book[$field] ?? ''));

$page_title = $edit ? 'Edit book' : 'Add book';
include __DIR__ . '/includes/header.php';
?>
<?php if ($success): ?>
    <div class="alert alert-success">Book saved (prototype).</div>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card form-card">
    <form method="post" action="book_form.php<?= $edit ? '?id=' . $id : '' ?>">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" required value="<?= $v('title') ?>">

        <label for="author">Author</label>
        <input type="text" id="author" name="author" required value="<?= $v('author') ?>">

        <label for="isbn">ISBN</label>
        <input type="text" id="isbn" name="isbn" required value="<?= $v('isbn') ?>">
        <div class="help">10 or 13 digits, no dashes.</div>

        <div class="form-row">
            <div>
                <label for="total_copies">Total copies</label>
                <input type="number" id="total_copies" name="total_copies" min="1" required value="<?= $v('total_copies') ?>">
            </div>
            <div>
                <label for="available_copies">Available copies</label>
                <input type="number" id="available_copies" name="available_copies" min="0" required value="<?= $v('available_copies') ?>">
            </div>
        </div>

        <div class="actions" style="margin-top:20px">
            <button type="submit">Save book</button>
            <a class="btn btn-secondary" href="books.php">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
