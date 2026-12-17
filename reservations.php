<?php
// PAGE: Reservations | Who: member (reserve), librarian (manage reservations)
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/reservation_rules.php';
require_login(['member', 'librarian']);

$user   = current_user();
$role   = $user['role'];
$notice = '';

if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'reserve') {
        $book = find_by_id($books, filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT) ?: 0);
        if (reservation_book_is_eligible($book, $reservations, $user['id'])) {
            $next_id = $reservations ? max(array_column($reservations, 'id')) + 1 : 1;
            $reservations[] = ['id' => $next_id, 'book_id' => (int)$book['id'], 'user_id' => (int)$user['id'], 'reserved_on' => date('Y-m-d'), 'status' => 'waiting'];
            $_SESSION['reservations'] = $reservations;
            $notice = 'Reservation placed for "' . $book['title'] . '".';
        } else $notice = 'This book cannot be reserved. It may be available or you may already have an active reservation.';
    } elseif ($action === 'cancel') {
        $id = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        foreach ($reservations as &$reservation) {
            if ((int)$reservation['id'] !== $id) continue;
            if (($role === 'librarian' || (int)$reservation['user_id'] === (int)$user['id']) && reservation_transition_allowed($reservation['status'], 'cancelled', $role)) {
                $reservation['status'] = 'cancelled'; $notice = 'Reservation cancelled.';
            }
            break;
        }
        unset($reservation); $_SESSION['reservations'] = $reservations;
        if (!$notice) $notice = 'Reservation could not be cancelled.';
    } elseif ($action === 'ready') {
        $id = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        foreach ($reservations as &$reservation) {
            if ((int)$reservation['id'] === $id && reservation_transition_allowed($reservation['status'], 'ready', $role)) { $reservation['status'] = 'ready'; $notice = 'Marked as ready for pickup.'; break; }
        }
        unset($reservation); $_SESSION['reservations'] = $reservations;
        if (!$notice) $notice = 'Reservation could not be marked ready.';
    }
}

$list = $role === 'member'
    ? array_filter($reservations, fn($r) => $r['user_id'] === $user['id'])
    : $reservations;

$page_title = $role === 'member' ? 'Reserve a book' : 'Manage reservations';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>

<?php if ($role === 'member'): ?>
    <div class="card form-card">
        <h2>New reservation</h2>
        <form method="post" action="reservations.php">
            <input type="hidden" name="action" value="reserve">
            <label for="book_id">Book (only books with no free copy)</label>
            <select id="book_id" name="book_id" required>
                <option value="">- choose a book -</option>
                <?php foreach ($books as $b): if ($b['available_copies'] > 0) continue; ?>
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
                    <?php if ($r['status'] !== 'cancelled'): ?>
                        <?php if ($role === 'librarian' && $r['status'] === 'waiting'): ?>
                            <form method="post" action="reservations.php">
                                <input type="hidden" name="action" value="ready"><input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                <button class="btn-small" type="submit">Mark ready</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="reservations.php" onsubmit="return confirm('Cancel this reservation?');">
                            <input type="hidden" name="action" value="cancel"><input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                            <button class="btn-small btn-danger" type="submit">Cancel</button>
                        </form>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="5">No reservations.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
