<?php
// PAGE: Search catalog | Who: member (search catalog), librarian (assist search) | Features: search catalog, assist search
require_once __DIR__ . '/includes/init.php';
require_login(['member', 'librarian']);

$user = current_user();
$role = $user['role'];

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$field = is_string($_GET['field'] ?? null) ? $_GET['field'] : 'all';
$only_a = isset($_GET['available']);
$results = Catalog::search($books, $q, $field, $only_a);

$notice = '';
$notice_type = 'success';
if (posted() && $role === 'member') {
    $book_id = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $book = find_by_id($books, $book_id);
    if (!$book || !create_book_reservation((int)$user['id'], $book_id)) {
        $notice = 'Reservation could not be created. The book may be available or you may already have an active reservation.';
        $notice_type = 'error';
    } else {
        $notice = 'Reservation created for "' . $book['title'] . '".';
        if ($db = library_pdo()) {
            try { $reservations = $db->query('SELECT id,book_id,user_id,reserved_on,status FROM reservations ORDER BY id DESC')->fetchAll(); } catch (Throwable $e) {}
        }
    }
}

$page_title = $role === 'librarian' ? 'Search (assist a member)' : 'Search catalog';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-<?= e($notice_type) ?>"><?= e($notice) ?><?php if ($notice_type === 'success'): ?> <a href="reservations.php">View your reservations</a>.<?php endif; ?></div><?php endif; ?>

<form method="get" action="search.php" class="toolbar">
    <input type="text" name="q" placeholder="Type a title, author or ISBN" value="<?= e($q) ?>">
    <select name="field">
        <option value="all"    <?= $field === 'all'    ? 'selected' : '' ?>>Everything</option>
        <option value="title"  <?= $field === 'title'  ? 'selected' : '' ?>>Title</option>
        <option value="author" <?= $field === 'author' ? 'selected' : '' ?>>Author</option>
        <option value="isbn"   <?= $field === 'isbn'   ? 'selected' : '' ?>>ISBN</option>
        <option value="category" <?= $field === 'category' ? 'selected' : '' ?>>Category</option>
    </select>
    <label style="margin:0;font-weight:400"><input type="checkbox" name="available" <?= $only_a ? 'checked' : '' ?>> Available only</label>
    <button type="submit">Search</button>
</form>

<div class="table-wrap">
    <table>
        <tr><th>Title</th><th>Author</th><th>Category</th><th>ISBN</th><th>Availability</th><th>Action</th></tr>
        <?php foreach ($results as $b): ?>
            <?php $in = $b['available_copies'] > 0; ?>
            <tr>
                <td><?= e($b['title']) ?></td>
                <td><?= e($b['author']) ?></td>
                <td><?= e($b['category']) ?></td>
                <td><?= e($b['isbn']) ?></td>
                <td>
                    <span class="badge <?= $in ? 'st-available' : 'st-out' ?>">
                        <?= $in ? (int)$b['available_copies'] . ' of ' . (int)$b['total_copies'] . ' available' : 'All copies out' ?>
                    </span>
                </td>
                <td>
                    <?php if ($role === 'member' && !$in): ?>
                        <form method="post" action="search.php?q=<?= rawurlencode($q) ?>&amp;field=<?= rawurlencode($field) ?><?= $only_a ? '&amp;available=1' : '' ?>">
                            <input type="hidden" name="book_id" value="<?= (int)$b['id'] ?>">
                            <button class="btn-small" type="submit">Reserve</button>
                        </form>
                    <?php elseif ($role === 'librarian' && $in): ?>
                        <a class="btn btn-small" href="checkout.php?book_id=<?= (int)$b['id'] ?>">Check out</a>
                    <?php elseif ($role === 'librarian'): ?>
                        <a class="btn btn-small btn-secondary" href="reservations.php">See reservations</a>
                    <?php else: ?>
                        <span class="help">Ask at the desk</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?><tr><td colspan="6">No books match your search.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
