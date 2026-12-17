<?php
// PAGE: Fines | Who: member (pay fines), admin (manage fines)
require_once __DIR__ . '/includes/init.php';
require_login(['member', 'admin']);

$user   = current_user();
$role   = $user['role'];
$notice = '';
$errors = [];
$fines = array_values($fines);

if (posted()) {
    $action = $_POST['action'] ?? '';
    $fine_id = (int)($_POST['fine_id'] ?? 0);
    $fine_index = null;
    foreach ($fines as $index => $candidate) if ((int)$candidate['id'] === $fine_id) { $fine_index = $index; break; }
    if ($fine_index === null) $errors[] = 'Fine not found. Refresh and try again.';
    elseif ($fines[$fine_index]['status'] !== 'unpaid') $errors[] = 'This fine has already been resolved.';
    elseif ($role === 'member' && (int)$fines[$fine_index]['user_id'] !== (int)$user['id']) $errors[] = 'You can only pay your own fines.';
    elseif ($role === 'member' && $action !== 'pay') $errors[] = 'That action is not available to members.';
    elseif ($role === 'admin' && !in_array($action, ['paid','waive'], true)) $errors[] = 'Unknown action.';
    else {
        $fines[$fine_index]['status'] = $action === 'waive' ? 'waived' : 'paid';
        if (save_fines($fines) === 'failed') {
            $fines[$fine_index]['status'] = 'unpaid';
            $errors[] = 'The fine update could not be saved. Refresh and try again.';
        } else {
            $notice = $action === 'waive' ? 'Fine waived.' : ($action === 'pay' ? 'Payment received. Fine marked as paid.' : 'Fine marked as paid.');
        }
    }
}

$list = $role === 'member'
    ? array_filter($fines, fn($f) => (int)$f['user_id'] === (int)$user['id'])
    : $fines;
$unpaid_sum = array_sum(array_map(fn($f) => $f['status'] === 'unpaid' ? $f['amount'] : 0, $list));

$page_title = $role === 'member' ? 'Pay fines' : 'Manage fines';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>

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
                                <input type="hidden" name="fine_id" value="<?= (int)$f['id'] ?>">
                                <button class="btn-small" type="submit">Pay now</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="fines.php">
                                <input type="hidden" name="action" value="paid">
                                <input type="hidden" name="fine_id" value="<?= (int)$f['id'] ?>">
                                <button class="btn-small" type="submit">Mark paid</button>
                            </form>
                            <form method="post" action="fines.php" onsubmit="return confirm('Waive this fine?');">
                                <input type="hidden" name="action" value="waive">
                                <input type="hidden" name="fine_id" value="<?= (int)$f['id'] ?>">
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
