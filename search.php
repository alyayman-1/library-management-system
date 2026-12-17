<?php
// PAGE: Search catalog | Who: member (search catalog), librarian (assist search) | Features: search catalog, assist search
require_once __DIR__ . '/includes/init.php';
require_login(['member', 'librarian']);

$user = current_user();
$role = $user['role'];

$q      = trim($_GET['q'] ?? '');
$field  = $_GET['field'] ?? 'all';
$only_a = isset($_GET['available']);

$results = array_filter($books, function ($b) use ($q, $field, $only_a) {
    if ($only_a && $b['available_copies'] < 1) return false;
    if ($q === '') return true;
    $haystack = match ($field) {
        'title'  => $b['title'],
        'author' => $b['author'],
        'isbn'   => $b['isbn'],
        default  => $b['title'] . ' ' . $b['author'] . ' ' . $b['isbn'],
    };
    return stripos($haystack, $q) !== false;
});

$reserved = isset($_GET['reserved']) ? (int)$_GET['reserved'] : 0;

$page_title = $role === 'librarian' ? 'Search (assist a member)' : 'Search catalog';
include __DIR__ . '/includes/header.php';
?>
<?php if ($reserved): ?>
    <div class="alert alert-success">"<?= e(book_title($reserved)) ?>" reserved (prototype).</div>
<?php endif; ?>

<form method="get" action="search.php" class="toolbar">
    <input type="text" name="q" placeholder="Type a title, author or ISBN" value="<?= e($q) ?>">
    <select name="field">
        <option value="all"    <?= $field === 'all'    ? 'selected' : '' ?>>Everything</option>
        <option value="title"  <?= $field === 'title'  ? 'selected' : '' ?>>Title</option>
        <option value="author" <?= $field === 'author' ? 'selected' : '' ?>>Author</option>
        <option value="isbn"   <?= $field === 'isbn'   ? 'selected' : '' ?>>ISBN</option>
    </select>
    <label style="margin:0;font-weight:400"><input type="checkbox" name="available" <?= $only_a ? 'checked' : '' ?>> Available only</label>
    <button type="submit">Search</button>
</form>

<div class="table-wrap">
    <table>
        <tr><th>Title</th><th>Author</th><th>ISBN</th><th>Availability</th><th>Action</th></tr>
        <?php foreach ($results as $b): ?>
            <?php $in = $b['available_copies'] > 0; ?>
            <tr>
                <td><?= e($b['title']) ?></td>
                <td><?= e($b['author']) ?></td>
                <td><?= e($b['isbn']) ?></td>
                <td>
                    <span class="badge <?= $in ? 'st-available' : 'st-out' ?>">
                        <?= $in ? (int)$b['available_copies'] . ' of ' . (int)$b['total_copies'] . ' available' : 'All copies out' ?>
                    </span>
                </td>
                <td>
                    <?php if ($role === 'member' && !$in): ?>
                        <a class="btn btn-small" href="search.php?reserved=<?= (int)$b['id'] ?>">Reserve</a>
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
        <?php if (!$results): ?><tr><td colspan="5">No books match your search.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
