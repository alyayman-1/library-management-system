<?php
// PAGE: Fines | Who: member (pay fines), admin (manage fines)
require_once __DIR__ . '/includes/init.php';
require_login(['member', 'admin']);

$user   = current_user();
$role   = $user['role'];
$notice = '';

if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'pay')    $notice = 'Payment received. Fine marked as paid (prototype).';
    if ($action === 'waive')  $notice = 'Fine waived (prototype).';
    if ($action === 'paid')   $notice = 'Fine marked as paid (prototype).';
}

$list = $role === 'member'
    ? array_filter($fines, fn($f) => $f['user_id'] === $user['id'])
    : $fines;
$unpaid_sum = array_sum(array_map(fn($f) => $f['status'] === 'unpaid' ? $f['amount'] : 0, $list));

$page_title = $role === 'member' ? 'Pay fines' : 'Manage fines';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>

<div class="card stat">
    <div class="num"><?= number_format($unpaid_sum, 2) ?> EGP</div>
    <div class="label"><?= $role === 'member' ? 'You owe' : 'Total unpaid' ?></div>
</div>

<div class="table-wrap">
    <table>
        <tr>
            <th>Fine</th>
            <?php if ($role === 'admin'): ?><th>Member</th><?php endif; ?>
            <th>Loan</th><th>Book</th><th>Amount</th><th>Status</th><th>Action</th>
        </tr>
        <?php foreach ($list as $f): ?>
            <?php $loan = find_by_id($loans, $f['loan_id']); ?>
            <tr>
                <td>#<?= (int)$f['id'] ?></td>
                <?php if ($role === 'admin'): ?><td><?= e(user_name($f['user_id'])) ?></td><?php endif; ?>
                <td>#<?= (int)$f['loan_id'] ?></td>
                <td><?= e($loan ? book_title($loan['book_id']) : '-') ?></td>
                <td><?= number_format($f['amount'], 2) ?> EGP</td>
                <td><span class="badge st-<?= e($f['status']) ?>"><?= e($f['status']) ?></span></td>
                <td class="actions">
                    <?php if ($f['status'] === 'unpaid'): ?>
                        <?php if ($role === 'member'): ?>
                            <form method="post" action="fines.php">
                                <input type="hidden" name="action" value="pay">
                                <button class="btn-small" type="submit">Pay now</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="fines.php">
                                <input type="hidden" name="action" value="paid">
                                <button class="btn-small" type="submit">Mark paid</button>
                            </form>
                            <form method="post" action="fines.php" onsubmit="return confirm('Waive this fine?');">
                                <input type="hidden" name="action" value="waive">
                                <button class="btn-small btn-danger" type="submit">Waive</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="7">No fines.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
