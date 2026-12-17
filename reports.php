<?php
// PAGE: Reports | Who: admin | Feature: reports
require_once __DIR__ . '/includes/init.php';
require_login(['admin']);

// count how many loans each book has had
$counts = [];
foreach ($loans as $l) {
    $counts[$l['book_id']] = ($counts[$l['book_id']] ?? 0) + 1;
}
arsort($counts);

$overdue_loans = array_filter($loans, fn($l) => $l['status'] === 'overdue');
$fines_paid    = array_sum(array_map(fn($f) => $f['status'] === 'paid'   ? $f['amount'] : 0, $fines));
$fines_unpaid  = array_sum(array_map(fn($f) => $f['status'] === 'unpaid' ? $f['amount'] : 0, $fines));

$page_title = 'Reports';
include __DIR__ . '/includes/header.php';
?>
<form method="get" action="reports.php" class="toolbar">
    <label for="from" style="margin:0">From</label><input type="date" id="from" name="from" style="width:auto" value="<?= e($_GET['from'] ?? '2026-09-01') ?>">
    <label for="to" style="margin:0">To</label><input type="date" id="to" name="to" style="width:auto" value="<?= e($_GET['to'] ?? '2026-10-31') ?>">
    <button type="submit">Update</button>
    <button type="button" class="btn-secondary" onclick="window.print()">Print</button>
</form>

<div class="grid grid-4">
    <div class="card stat"><div class="num"><?= count($loans) ?></div><div class="label">Loans in period</div></div>
    <div class="card stat"><div class="num"><?= count($overdue_loans) ?></div><div class="label">Overdue now</div></div>
    <div class="card stat"><div class="num"><?= number_format($fines_paid, 2) ?></div><div class="label">Fines collected (EGP)</div></div>
    <div class="card stat"><div class="num"><?= number_format($fines_unpaid, 2) ?></div><div class="label">Fines outstanding (EGP)</div></div>
</div>

<div class="grid grid-2">
    <div>
        <h2>Most borrowed books</h2>
        <div class="table-wrap"><table>
            <tr><th>Book</th><th>Times borrowed</th></tr>
            <?php foreach ($counts as $book_id => $n): ?>
                <tr><td><?= e(book_title($book_id)) ?></td><td><?= (int)$n ?></td></tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div>
        <h2>Overdue loans</h2>
        <div class="table-wrap"><table>
            <tr><th>Member</th><th>Book</th><th>Due</th></tr>
            <?php foreach ($overdue_loans as $l): ?>
                <tr><td><?= e(user_name($l['user_id'])) ?></td><td><?= e(book_title($l['book_id'])) ?></td><td><?= e($l['due_date']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$overdue_loans): ?><tr><td colspan="3">No overdue loans.</td></tr><?php endif; ?>
        </table></div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
