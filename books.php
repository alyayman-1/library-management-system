<?php
// PAGE: Books list | Who: admin | Feature: manage books
require_once __DIR__ . '/includes/init.php';
require_login(['admin']);

require_once __DIR__.'/includes/book_action.php';
$notice = $_SESSION['book_notice'] ?? '';
unset($_SESSION['book_notice']);
$error = '';
if (posted() && ($_POST['action'] ?? '') === 'delete') {
    $id = filter_var($_POST['book_id'] ?? '', FILTER_VALIDATE_INT);
    $error = bookAction(fn() => $catalog->delete($id ?: 0), 'Book deleted.');
}
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$list = Catalog::search($books, $q, 'all', false);

$page_title = 'Manage books';
include __DIR__ . '/includes/header.php';
?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>

<div class="toolbar">
    <form method="get" action="books.php" class="toolbar">
        <input type="text" name="q" placeholder="Search title, author, category or ISBN" value="<?= e($q) ?>">
        <button type="submit">Search</button>
    </form>
    <a class="btn" href="book_form.php">+ Add book</a>
</div>

<div class="table-wrap">
    <table>
        <tr><th>ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Total</th><th>Available</th><th>Actions</th></tr>
        <?php foreach ($list as $b): ?>
            <tr>
                <td><?= (int)$b['id'] ?></td>
                <td><?= e($b['title']) ?></td>
                <td><?= e($b['author']) ?></td>
                <td><?= e($b['isbn']) ?></td>
                <td><?= (int)$b['total_copies'] ?></td>
                <td><?= (int)$b['available_copies'] ?></td>
                <td class="actions">
                    <a class="btn btn-small btn-secondary" href="book_form.php?id=<?= (int)$b['id'] ?>">Edit</a>
                    <form method="post" action="books.php" onsubmit="return confirm('Delete this book?');">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['book_token']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="book_id" value="<?= (int)$b['id'] ?>">
                        <button class="btn-small btn-danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="7">No books found.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
