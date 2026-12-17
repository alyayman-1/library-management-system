<?php
// PAGE: Checkout | Who: librarian | Feature: checkout and return
require_once __DIR__ . '/includes/init.php';
require_login(['librarian']);

$errors = [];
$success = '';
$sel_book = (int)($_GET['book_id'] ?? $_POST['book_id'] ?? 0);
$sel_user = (int)($_POST['user_id'] ?? 0);

if (posted()) {
    $member = find_by_id($users, $sel_user);
    if (!$member || $member['role'] !== 'member') $errors[] = 'Choose a valid member.';
    elseif ($member['status'] === 'blocked') $errors[] = 'This member is blocked and cannot borrow.';
    if (!find_by_id($books, $sel_book)) $errors[] = 'Choose a valid book.';

    if (!$errors) {
        $result = circulation_checkout($books, $loans, $sel_book, $sel_user);
        if (!$result['success']) $errors[] = $result['error'];
        else {
            $_SESSION['library_books'] = $books;
            $_SESSION['library_loans'] = $loans;
            $success = 'Checked out "' . book_title($sel_book) . '" to ' . $member['name'] . '. Due date: ' . $result['loan']['due_date'] . '.';
        }
    }
}

$page_title = 'Checkout';
include __DIR__ . '/includes/header.php';
?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<div class="card form-card">
    <form method="post" action="checkout.php">
        <label for="user_id">Member</label>
        <select id="user_id" name="user_id" required>
            <option value="">- choose a member -</option>
            <?php foreach ($users as $u): if ($u['role'] !== 'member') continue; ?>
                <option value="<?= (int)$u['id'] ?>" <?= $sel_user === (int)$u['id'] ? 'selected' : '' ?>>
                    <?= e($u['name']) ?> (<?= e($u['email']) ?>)<?= $u['status'] === 'blocked' ? ' - blocked' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="book_id">Book</label>
        <select id="book_id" name="book_id" required>
            <option value="">- choose a book -</option>
            <?php foreach ($books as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= $sel_book === (int)$b['id'] ? 'selected' : '' ?>>
                    <?= e($b['title']) ?> (<?= (int)$b['available_copies'] ?> available)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="help">Loan period is 14 days.</div>
        <div class="actions" style="margin-top:20px">
            <button type="submit">Check out</button>
            <a class="btn btn-secondary" href="dashboard.php">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
