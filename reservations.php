<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/reservation_rules.php';
require_login(['member', 'librarian']);

$user = current_user();
$role = $user['role'];
$notice = '';
$notice_type = 'success';
try { $conn = library_db(); } catch (Throwable $error) {
    error_log('Library database connection failed: ' . $error->getMessage());
    http_response_code(503); $page_title = $role === 'member' ? 'Reserve a book' : 'Manage reservations';
    include __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">MySQL is unavailable. Start MySQL in XAMPP and import database/library_db.sql before using reservations.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}
$reservation_date_column = library_db_column($conn, 'reservations', ['reserved_on', 'reserved_date']);

if (posted()) {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'reserve' && $role === 'member') {
            $book_id = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
            $conn->begin_transaction();
            $stmt = $conn->prepare('SELECT id, title, available_copies FROM books WHERE id = ? FOR UPDATE');
            $stmt->bind_param('i', $book_id); $stmt->execute(); $book = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $stmt = $conn->prepare("SELECT id FROM reservations WHERE book_id = ? AND user_id = ? AND status IN ('waiting','ready') LIMIT 1");
            $stmt->bind_param('ii', $book_id, $user['id']); $stmt->execute(); $duplicate = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$book || !reservation_book_is_eligible($book, [], $user['id']) || $duplicate) {
                $conn->rollback();
                $notice = 'This book cannot be reserved. It may be available or you may already have an active reservation.';
                $notice_type = 'error';
            } else {
                $stmt = $conn->prepare("INSERT INTO reservations (book_id,user_id,`$reservation_date_column`,status) VALUES (?, ?, CURRENT_DATE, 'waiting')");
                $stmt->bind_param('ii', $book_id, $user['id']); $stmt->execute(); $stmt->close(); $conn->commit();
                $notice = 'Reservation placed for "' . $book['title'] . '".';
            }
        } elseif (in_array($action, ['cancel','ready'], true)) {
            $id = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
            $conn->begin_transaction();
            $stmt = $conn->prepare('SELECT user_id,status FROM reservations WHERE id = ? FOR UPDATE');
            $stmt->bind_param('i', $id); $stmt->execute(); $reservation = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $target = $action === 'cancel' ? 'cancelled' : 'ready';
            $allowed = $reservation && ($role === 'librarian' || (int)$reservation['user_id'] === (int)$user['id'])
                && reservation_transition_allowed($reservation['status'], $target, $role);
            if (!$allowed) {
                $conn->rollback(); $notice = 'Reservation could not be updated.'; $notice_type = 'error';
            } else {
                $stmt = $conn->prepare('UPDATE reservations SET status = ? WHERE id = ?');
                $stmt->bind_param('si', $target, $id); $stmt->execute(); $stmt->close(); $conn->commit();
                $notice = $target === 'ready' ? 'Marked as ready for pickup.' : 'Reservation cancelled.';
            }
        }
    } catch (Throwable $error) {
        if ($conn->errno === 0) { /* connection remains usable; transaction is rolled back below */ }
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log('Reservation action failed: ' . $error->getMessage());
        $notice = 'The reservation could not be saved. Check that MySQL is running and the library database is set up.';
        $notice_type = 'error';
    }
}

$books = [];
$result = $conn->query('SELECT id,title,author,available_copies FROM books ORDER BY title');
while ($row = $result->fetch_assoc()) $books[] = $row;
$stmt = $conn->prepare('SELECT r.id,r.book_id,r.user_id,r.`' . $reservation_date_column . '` AS reserved_on,r.status,b.title,u.name AS member_name FROM reservations r JOIN books b ON b.id=r.book_id JOIN users u ON u.id=r.user_id ' . ($role === 'member' ? 'WHERE r.user_id=? ' : '') . 'ORDER BY r.`' . $reservation_date_column . '` DESC,r.id DESC');
if ($role === 'member') $stmt->bind_param('i', $user['id']);
$stmt->execute(); $result = $stmt->get_result(); $list = $result->fetch_all(MYSQLI_ASSOC); $stmt->close();

$page_title = $role === 'member' ? 'Reserve a book' : 'Manage reservations';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-<?= e($notice_type) ?>"><?= e($notice) ?></div><?php endif; ?>
<?php if ($role === 'member'): ?>
<div class="card form-card"><h2>New reservation</h2><form method="post" action="reservations.php">
    <input type="hidden" name="action" value="reserve"><label for="book_id">Book (only books with no free copy)</label>
    <select id="book_id" name="book_id" required><option value="">- choose a book -</option>
    <?php foreach ($books as $book): if ((int)$book['available_copies'] > 0) continue; ?><option value="<?= (int)$book['id'] ?>"><?= e($book['title']) ?></option><?php endforeach; ?>
    </select><button type="submit" style="margin-top:16px">Reserve</button>
</form></div><h2>My reservations</h2>
<?php endif; ?>
<div class="table-wrap"><table><tr><th>Book</th><?php if ($role === 'librarian'): ?><th>Member</th><?php endif; ?><th>Reserved on</th><th>Status</th><th>Action</th></tr>
<?php foreach ($list as $reservation): ?><tr><td><?= e($reservation['title']) ?></td><?php if ($role === 'librarian'): ?><td><?= e($reservation['member_name']) ?></td><?php endif; ?><td><?= e($reservation['reserved_on']) ?></td><td><span class="badge st-<?= e($reservation['status']) ?>"><?= e($reservation['status']) ?></span></td><td class="actions">
<?php if ($reservation['status'] !== 'cancelled'): ?>
<?php if ($role === 'librarian' && $reservation['status'] === 'waiting'): ?><form method="post"><input type="hidden" name="action" value="ready"><input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>"><button class="btn-small" type="submit">Mark ready</button></form><?php endif; ?>
<form method="post" onsubmit="return confirm('Cancel this reservation?');"><input type="hidden" name="action" value="cancel"><input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>"><button class="btn-small btn-danger" type="submit">Cancel</button></form>
<?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="5">No reservations.</td></tr><?php endif; ?></table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
