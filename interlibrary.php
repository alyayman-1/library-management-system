<?php
// PAGE: Inter-library requests | Who: librarian | Feature: inter-library loans
// (table: interlibrary_requests)
require_once __DIR__ . '/includes/init.php';
require_login(['librarian']);

$notice = '';
if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'new')      $notice = 'Request sent to the partner library (prototype).';
    if ($action === 'approve')  $notice = 'Request approved (prototype).';
    if ($action === 'received') $notice = 'Marked as received (prototype).';
    if ($action === 'reject')   $notice = 'Request rejected (prototype).';
}

$page_title = 'Inter-library requests';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>

<div class="table-wrap">
    <table>
        <tr><th>ID</th><th>Requested for</th><th>Book title</th><th>Partner library</th><th>Date</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($interlibrary_requests as $r): ?>
            <tr>
                <td>#<?= (int)$r['id'] ?></td>
                <td><?= e(user_name($r['user_id'])) ?></td>
                <td><?= e($r['title']) ?></td>
                <td><?= e($r['partner_library']) ?></td>
                <td><?= e($r['requested_on']) ?></td>
                <td><span class="badge st-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td class="actions">
                    <?php if ($r['status'] === 'pending'): ?>
                        <form method="post" action="interlibrary.php"><input type="hidden" name="action" value="approve"><button class="btn-small" type="submit">Approve</button></form>
                        <form method="post" action="interlibrary.php"><input type="hidden" name="action" value="reject"><button class="btn-small btn-danger" type="submit">Reject</button></form>
                    <?php elseif ($r['status'] === 'approved'): ?>
                        <form method="post" action="interlibrary.php"><input type="hidden" name="action" value="received"><button class="btn-small" type="submit">Mark received</button></form>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="card form-card">
    <h2>New inter-library request</h2>
    <form method="post" action="interlibrary.php">
        <input type="hidden" name="action" value="new">
        <label for="user_id">Member</label>
        <select id="user_id" name="user_id" required>
            <option value="">- choose a member -</option>
            <?php foreach ($users as $u): if ($u['role'] !== 'member') continue; ?>
                <option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="title">Book title</label>
        <input type="text" id="title" name="title" required>
        <label for="partner_library">Partner library</label>
        <input type="text" id="partner_library" name="partner_library" required>
        <button type="submit" style="margin-top:16px">Send request</button>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
