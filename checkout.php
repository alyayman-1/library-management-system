<?php
// PAGE: Checkout | Who: librarian | Feature: checkout and return
require_once __DIR__ . '/includes/init.php';
require_login(['librarian']);

$errors = [];
$success = '';
$sel_book = (int)($_GET['book_id'] ?? $_POST['book_id'] ?? 0);
$sel_user = (int)($_POST['user_id'] ?? 0);

if (posted()) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $book    = find_by_id($books, $sel_book);
    $member  = find_by_id($users, $user_id);

    if (!$member || $member['role'] !== 'member') $errors[] = 'Choose a member.';
    elseif ($member['status'] === 'blocked')      $errors[] = 'This member is blocked and cannot borrow.';
    if (!$book)                                   $errors[] = 'Choose a book.';
    elseif ((int)$book['available_copies'] < 1 && !book_has_ready_reservation((int)$book['id'])) {
        $errors[] = 'No copy is available for checkout to this member.';
    }

    if (!$errors) {
        $loan = checkout_book($user_id, $sel_book);
        if (!$loan) {
            $errors[] = 'Checkout failed. No copy is available, or the database could not save the loan.';
        } else {
            $success = 'Checked out "' . $book['title'] . '" to ' . $member['name'] . '. Due date: ' . $loan['due_date'] . '.';
            $books = $catalog->all();
            if ($db = library_pdo()) {
                try { $reservations = $db->query('SELECT id,book_id,user_id,reserved_on,status FROM reservations ORDER BY id DESC')->fetchAll(); } catch (Throwable $e) {}
            }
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
            <?php foreach ($books as $b): if ((int)$b['available_copies'] < 1 && !book_has_ready_reservation((int)$b['id'])) continue; ?>
                <option value="<?= (int)$b['id'] ?>" <?= $sel_book === (int)$b['id'] ? 'selected' : '' ?>>
                    <?= e($b['title']) ?> (<?= (int)$b['available_copies'] ?> available<?= book_has_ready_reservation((int)$b['id']) ? ', ready reservation' : '' ?>)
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
