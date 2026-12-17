<?php
// PAGE: Reservations | Who: member (reserve), librarian (manage reservations)
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/reservation_rules.php';
require_login(['member', 'librarian']);

$user   = current_user();
$role   = $user['role'];
$notice = '';
$notice_type = 'success';

if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'reserve') {
        $book_id = (int)($_POST['book_id'] ?? 0);
        $book = find_by_id($books, $book_id);
        if ($role !== 'member' || !$book || !create_book_reservation((int)$user['id'], $book_id)) {
            $notice = 'Reservation failed. Choose an unavailable book, and avoid duplicate active reservations.';
            $notice_type = 'error';
        } else {
            $notice = 'Reservation created for "' . $book['title'] . '".';
        }
    } elseif (in_array($action, ['cancel', 'ready'], true)) {
        $reservation_id = (int)($_POST['reservation_id'] ?? 0);
        if (update_book_reservation($reservation_id, $action, (int)$user['id'], $role)) {
            $notice = $action === 'ready' ? 'Reservation is ready for pickup.' : 'Reservation cancelled.';
        } else {
            $notice = $action === 'ready'
                ? 'Could not mark ready. Make sure a copy is available.'
                : 'Could not cancel this reservation.';
            $notice_type = 'error';
        }
    }
    $books = $catalog->all();
    if ($db = library_pdo()) {
        try {
            $reservations = $db->query('SELECT id,book_id,user_id,reserved_on,status FROM reservations ORDER BY id DESC')->fetchAll();
        } catch (Throwable $e) {}
    }
}

$list = $role === 'member'
    ? array_filter($reservations, fn($r) => (int)$r['user_id'] === (int)$user['id'])
    : $reservations;

$page_title = $role === 'member' ? 'Reserve a book' : 'Manage reservations';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-<?= e($notice_type) ?>"><?= e($notice) ?></div><?php endif; ?>

<?php if ($role === 'member'): ?>
    <div class="card form-card">
        <h2>New reservation</h2>
        <form method="post" action="reservations.php">
            <input type="hidden" name="action" value="reserve">
            <label for="book_id">Book (only books with no free copy)</label>
            <select id="book_id" name="book_id" required>
                <option value="">- choose a book -</option>
                <?php foreach ($books as $b): if ((int)$b['available_copies'] > 0) continue; ?>
                    <option value="<?= (int)$b['id'] ?>"><?= e($b['title']) ?> - <?= e($b['author']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" style="margin-top:16px">Reserve</button>
        </form>
    </div>
    <h2>My reservations</h2>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <tr>
            <th>Book</th>
            <?php if ($role === 'librarian'): ?><th>Member</th><?php endif; ?>
            <th>Reserved on</th><th>Status</th><th>Action</th>
        </tr>
        <?php foreach ($list as $r): ?>
            <tr>
                <td><?= e(book_title($r['book_id'])) ?></td>
                <?php if ($role === 'librarian'): ?><td><?= e(user_name($r['user_id'])) ?></td><?php endif; ?>
                <td><?= e($r['reserved_on']) ?></td>
                <td><span class="badge st-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td class="actions">
                    <?php if (in_array($r['status'], ['waiting', 'ready'], true)): ?>
                        <?php if ($role === 'librarian' && $r['status'] === 'waiting'): ?>
                            <form method="post" action="reservations.php">
                                <input type="hidden" name="action" value="ready">
                                <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                <button class="btn-small" type="submit">Mark ready</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="reservations.php" onsubmit="return confirm('Cancel this reservation?');">
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                            <button class="btn-small btn-danger" type="submit">Cancel</button>
                        </form>
                    <?php elseif ($r['status'] === 'fulfilled'): ?>Checked out<?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="5">No reservations.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
