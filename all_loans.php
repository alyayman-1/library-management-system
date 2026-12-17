<?php
// PAGE: All loans | Who: admin and librarian | Features: reports, checkout and return
require_once __DIR__ . '/includes/init.php';
require_login(['admin', 'librarian']);

$allowedFilters = ['all', 'active', 'overdue', 'returned'];
$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, $allowedFilters, true)) $filter = 'all';
$list = array_filter($loans, fn($l) => $filter === 'all' || $l['status'] === $filter);
usort($list, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);

$page_title = 'All loans';
include __DIR__ . '/includes/header.php';
?>
<form method="get" action="all_loans.php" class="toolbar">
    <label for="status" style="margin:0">Show:</label>
    <select name="status" id="status" onchange="this.form.submit()">
        <?php foreach ($allowedFilters as $s): ?>
            <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Filter</button></noscript>
</form>
<div class="table-wrap">
    <table>
        <tr><th>Loan</th><th>Member</th><th>Book</th><th>Borrowed on</th><th>Due date</th><th>Returned on</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($list as $l): ?>
            <tr>
                <td>#<?= (int)$l['id'] ?></td>
                <td><?= e(user_name($l['user_id'])) ?></td>
                <td><?= e(book_title($l['book_id'])) ?></td>
                <td><?= e($l['loan_date']) ?></td>
                <td><?= e($l['due_date']) ?></td>
                <td><?= e($l['return_date'] ?? '-') ?></td>
                <td><span class="badge st-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
                <td>
                    <?php if (current_user()['role'] === 'librarian' && $l['status'] !== 'returned'): ?>
                        <a class="btn btn-small" href="return.php?loan_id=<?= (int)$l['id'] ?>">Return</a>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="8">No loans found.</td></tr><?php endif; ?>
    </table>
</div>
