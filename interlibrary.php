<?php
// PAGE: Inter-library requests | Who: librarian | Feature: inter-library loans
// (table: interlibrary_requests)
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/interlibrary_rules.php';
require_login(['librarian']);

$notice = '';
if (posted()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'new') {
        $member_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $title = trim((string)($_POST['title'] ?? ''));
        $partner = trim((string)($_POST['partner_library'] ?? ''));
        if (valid_interlibrary_request($member_id, $title, $partner, $users)) {
            $next_id = $interlibrary_requests ? max(array_column($interlibrary_requests, 'id')) + 1 : 1;
            $interlibrary_requests[] = ['id'=>$next_id,'user_id'=>$member_id,'title'=>$title,'partner_library'=>$partner,'requested_on'=>date('Y-m-d'),'status'=>'pending'];
            $_SESSION['interlibrary_requests'] = $interlibrary_requests;
            $notice = 'Inter-library request created.';
        } else $notice = 'Choose a valid member and enter a book title and partner library within the length limits.';
    } else {
        $id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $to = ['approve'=>'approved','reject'=>'rejected','received'=>'received'][$action] ?? '';
        foreach ($interlibrary_requests as &$request) {
            if ((int)$request['id'] === $id && interlibrary_transition_allowed($request['status'], $to)) {
                $request['status'] = $to; $notice = 'Request status updated to ' . $to . '.'; break;
            }
        }
        unset($request); $_SESSION['interlibrary_requests'] = $interlibrary_requests;
        if (!$notice) $notice = 'That status change is not allowed.';
    }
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
                        <form method="post" action="interlibrary.php"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn-small" type="submit">Approve</button></form>
                        <form method="post" action="interlibrary.php"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn-small btn-danger" type="submit">Reject</button></form>
                    <?php elseif ($r['status'] === 'approved'): ?>
                        <form method="post" action="interlibrary.php"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="received"><button class="btn-small" type="submit">Mark received</button></form>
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
