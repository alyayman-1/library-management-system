<?php
// PAGE: Add / Edit book | Who: admin | Feature: manage books
require_once __DIR__ . '/includes/init.php';
require_login(['admin']);

require_once __DIR__.'/includes/book_action.php';
$edit = array_key_exists('id', $_GET);
$id = $edit ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
$book = $edit && $id > 0 ? find_by_id($books, $id) : null;
if ($edit && !$book) {
    http_response_code(404);
    exit('Book not found.');
}
$errors = [];
if (posted()) {
    $errors[] = bookAction(fn() => $catalog->save($_POST, $id), 'Book saved.');
}
$v = fn($field) => e(is_string($_POST[$field] ?? null) ? $_POST[$field] : ($book[$field] ?? ''));

$page_title = $edit ? 'Edit book' : 'Add book';
include __DIR__ . '/includes/header.php';
?>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card form-card">
    <form method="post" action="book_form.php<?= $edit ? '?id=' . $id : '' ?>">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['book_token']) ?>">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" required value="<?= $v('title') ?>">

        <label for="author">Author</label>
        <input type="text" id="author" name="author" required value="<?= $v('author') ?>">

        <label for="category">Category</label>
        <input type="text" id="category" name="category" maxlength="100" required value="<?= $v('category') ?>">

        <label for="isbn">ISBN</label>
        <input type="text" id="isbn" name="isbn" required value="<?= $v('isbn') ?>">
        <div class="help">ISBN-10 or ISBN-13 without dashes. ISBN-10 may end in X.</div>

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
