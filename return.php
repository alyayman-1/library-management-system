<?php
// PAGE: Return | Who: librarian | Feature: checkout and return
require_once __DIR__ . '/includes/init.php';
require_login(['librarian']);

$open = array_filter($loans, fn($l) => $l['status'] !== 'returned');
$sel_loan = (int)($_GET['loan_id'] ?? $_POST['loan_id'] ?? 0);
$success = '';
$error = '';

if (posted()) {
    $result = circulation_return($books, $loans, $fines, $sel_loan);
    if (!$result['success']) {
        $error = $result['error'];
    } else {
        $_SESSION['library_books'] = $books;
        $_SESSION['library_loans'] = $loans;
        $_SESSION['library_fines'] = $fines;
        save_fines($fines);
        $open = array_filter($loans, fn($l) => $l['status'] !== 'returned');
        $success = 'Returned "' . book_title($result['loan']['book_id']) . '". ';
        $success .= $result['late_days'] > 0
            ? 'It was ' . $result['late_days'] . ' day(s) late: fine of ' . number_format($result['fine']['amount'], 2) . ' EGP created.'
            : 'Returned on time, no fine.';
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
