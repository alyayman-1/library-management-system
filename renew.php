<?php
// PAGE: Renew | Who: member | Feature: renew
require_once __DIR__ . '/includes/init.php';
require_login(['member']);

$user = current_user();
$mine = array_filter($loans, fn($l) => (int)$l['user_id'] === (int)$user['id'] && $l['status'] !== 'returned');
$notice = '';
$kind = 'success';

if (posted() || isset($_GET['loan_id'])) {
    $loanId = (int)($_POST['loan_id'] ?? $_GET['loan_id'] ?? 0);
    $result = circulation_renew($loans, $loanId, $user['id']);
    if (!$result['success']) {
        $notice = $result['error'];
        $kind = 'error';
    } else {
        $_SESSION['library_loans'] = $loans;
        $notice = 'Renewed "' . book_title($result['loan']['book_id']) . '". New due date: ' . $result['loan']['due_date'] . '.';
        $mine = array_filter($loans, fn($l) => (int)$l['user_id'] === (int)$user['id'] && $l['status'] !== 'returned');
    }
}

$page_title = 'Renew a book';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-<?= e($kind) ?>"><?= e($notice) ?></div><?php endif; ?>
<div class="table-wrap">
    <table>
        <tr><th>Book</th><th>Due date</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($mine as $l): ?>
            <tr>
                <td><?= e(book_title($l['book_id'])) ?></td>
                <td><?= e($l['due_date']) ?></td>
                <td><span class="badge st-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
                <td>
                    <?php if ($l['status'] === 'active'): ?>
                        <form method="post" action="renew.php"><input type="hidden" name="loan_id" value="<?= (int)$l['id'] ?>"><button class="btn-small" type="submit">Renew +14 days</button></form>
                    <?php else: ?><span class="help">Overdue loans cannot be renewed.</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$mine): ?><tr><td colspan="4">You have no books to renew.</td></tr><?php endif; ?>
    </table>
</div>
<p class="help">A book can be renewed if it is active and not overdue. Each renewal adds 14 days to the current due date.</p>
<?php include __DIR__ . '/includes/footer.php'; ?>
