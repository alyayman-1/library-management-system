<?php
// PAGE: My loans | Who: member | Feature: member loan history
require_once __DIR__ . '/includes/init.php';
require_login(['member']);

$user = current_user();
$mine = array_values(array_filter($loans, fn($l) => (int)$l['user_id'] === (int)$user['id']));
usort($mine, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);

$page_title = 'My loans';
include __DIR__ . '/includes/header.php';
?>
<div class="table-wrap">
    <table>
        <tr><th>Loan</th><th>Book</th><th>Borrowed on</th><th>Due date</th><th>Returned on</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($mine as $l): ?>
            <tr>
                <td>#<?= (int)$l['id'] ?></td>
                <td><?= e(book_title($l['book_id'])) ?></td>
                <td><?= e($l['loan_date']) ?></td>
                <td><?= e($l['due_date']) ?></td>
                <td><?= e($l['return_date'] ?? '-') ?></td>
                <td><span class="badge st-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
                <td>
                    <?php if ($l['status'] === 'active'): ?>
                        <a class="btn btn-small" href="renew.php?loan_id=<?= (int)$l['id'] ?>">Renew</a>
                    <?php elseif ($l['status'] === 'overdue'): ?>
                        <span class="help">Return it, then pay the fine</span>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$mine): ?><tr><td colspan="7">You have not borrowed any books yet.</td></tr><?php endif; ?>
    </table>
</div>
