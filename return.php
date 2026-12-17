<?php
// PAGE: Return | Who: librarian | Feature: checkout and return
require_once __DIR__ . '/includes/init.php';
require_login(['librarian']);

$open = array_filter($loans, fn($l) => $l['status'] !== 'returned');
$sel_loan = (int)($_GET['loan_id'] ?? $_POST['loan_id'] ?? 0);
$success = '';
$error = '';

if (posted()) {
    $loan = find_by_id($loans, $sel_loan);
    if (!$loan || $loan['status'] === 'returned') {
        $error = 'Choose a loan that is still open.';
    } else {
        $result = return_book_loan($sel_loan);
        if (!$result) {
            $error = 'The return could not be saved. Refresh the page and try again.';
        } else {
            $fine_amount = $result['amount'];
            $late_days = (int) round($fine_amount / FINE_PER_DAY);
            $success   = 'Returned "' . book_title($result['loan']['book_id']) . '". ';
            $success  .= $late_days > 0
                ? 'It is ' . $late_days . ' day(s) late: fine of ' . number_format($fine_amount, 2) . ' EGP created.'
                : 'Returned on time, no fine.';
            if ($db = library_pdo()) {
                try {
                    $loans = $db->query('SELECT id,book_id,user_id,loan_date,due_date,return_date,status FROM loans ORDER BY id DESC')->fetchAll();
                } catch (Throwable $e) {}
            }
            $open = array_filter($loans, fn($l) => $l['status'] !== 'returned');
        }
    }
}

$page_title = 'Return a book';
include __DIR__ . '/includes/header.php';
?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="card form-card">
    <form method="post" action="return.php">
        <label for="loan_id">Open loan</label>
        <select id="loan_id" name="loan_id" required>
            <option value="">- choose a loan -</option>
            <?php foreach ($open as $l): ?>
                <option value="<?= (int)$l['id'] ?>" <?= $sel_loan === (int)$l['id'] ? 'selected' : '' ?>>
                    #<?= (int)$l['id'] ?> - <?= e(book_title($l['book_id'])) ?> - <?= e(user_name($l['user_id'])) ?> (due <?= e($l['due_date']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="help">Late returns create a fine automatically (<?= number_format(FINE_PER_DAY, 2) ?> EGP per day).</div>
        <div class="actions" style="margin-top:20px">
            <button type="submit">Return book</button>
            <a class="btn btn-secondary" href="all_loans.php">See all loans</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
