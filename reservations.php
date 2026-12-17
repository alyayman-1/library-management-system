<?php
// PAGE: Reservations | Who: member (reserve), librarian (manage reservations)
require_once __DIR__ . '/includes/init.php';
require_login(['member', 'librarian']);

$user   = current_user();
$role   = $user['role'];
$notice = '';

if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'reserve') {
        $notice = 'Reserved "' . book_title($_POST['book_id'] ?? 0) . '" (prototype).';
    } elseif ($action === 'cancel') {
        $notice = 'Reservation cancelled (prototype).';
    } elseif ($action === 'ready') {
        $notice = 'Marked as ready for pickup. The member will be told (prototype).';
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
                                <input type="hidden" name="action" value="ready">
                                <button class="btn-small" type="submit">Mark ready</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="reservations.php" onsubmit="return confirm('Cancel this reservation?');">
                            <input type="hidden" name="action" value="cancel">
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
