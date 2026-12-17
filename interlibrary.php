<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/interlibrary_rules.php';
require_login(['librarian']);

$notice = '';
$notice_type = 'success';
try { $conn = library_db(); } catch (Throwable $error) {
    error_log('Library database connection failed: ' . $error->getMessage());
    http_response_code(503); $page_title = 'Inter-library requests';
    include __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">MySQL is unavailable. Start MySQL in XAMPP and import database/library_db.sql before using inter-library requests.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}
$user_columns = library_db_columns($conn, 'users');
$member_status_filter = in_array('status', $user_columns, true) ? " AND status='active'" : '';
$members = $conn->query("SELECT id,name,role FROM users WHERE role='member'" . $member_status_filter . ' ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$request_columns = library_db_columns($conn, 'interlibrary_requests');
if (!in_array('partner_library', $request_columns, true) || !in_array('requested_on', $request_columns, true)) {
    http_response_code(503); $page_title = 'Inter-library requests';
    include __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">Run database/upgrade_amr_features.sql in phpMyAdmin to add persistent partner-library and request-date fields.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}

if (posted()) {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'new') {
            $member_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
            $title = trim((string)($_POST['title'] ?? ''));
            $partner = trim((string)($_POST['partner_library'] ?? ''));
            if (valid_interlibrary_request($member_id, $title, $partner, $members)) {
                $stmt = $conn->prepare("INSERT INTO interlibrary_requests (user_id,title,partner_library,requested_on,status) VALUES (?, ?, ?, CURRENT_DATE, 'pending')");
                $stmt->bind_param('iss', $member_id, $title, $partner); $stmt->execute(); $stmt->close();
                $notice = 'Inter-library request created.';
            } else { $notice = 'Choose an active member and enter a book title and partner library within the length limits.'; $notice_type = 'error'; }
        } else {
            $id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
            $target = ['approve'=>'approved','reject'=>'rejected','received'=>'received'][$action] ?? '';
            $conn->begin_transaction();
            $stmt = $conn->prepare('SELECT status FROM interlibrary_requests WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $id); $stmt->execute(); $request = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if ($request && interlibrary_transition_allowed($request['status'], $target)) {
                $stmt = $conn->prepare('UPDATE interlibrary_requests SET status=? WHERE id=?');
                $stmt->bind_param('si', $target, $id); $stmt->execute(); $stmt->close(); $conn->commit();
                $notice = 'Request status updated to ' . $target . '.';
            } else { $conn->rollback(); $notice = 'That status change is not allowed.'; $notice_type = 'error'; }
        }
    } catch (Throwable $error) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log('Inter-library request action failed: ' . $error->getMessage());
        $notice = 'The request could not be saved. Check that MySQL is running and the library database is set up.';
        $notice_type = 'error';
    }
}

$requests = $conn->query('SELECT r.id,r.user_id,r.title,r.partner_library,r.requested_on,r.status,u.name AS member_name FROM interlibrary_requests r JOIN users u ON u.id=r.user_id ORDER BY r.requested_on DESC,r.id DESC')->fetch_all(MYSQLI_ASSOC);
$page_title = 'Inter-library requests';
include __DIR__ . '/includes/header.php';
?>
<?php if ($notice): ?><div class="alert alert-<?= e($notice_type) ?>"><?= e($notice) ?></div><?php endif; ?>
<div class="table-wrap"><table><tr><th>ID</th><th>Requested for</th><th>Book title</th><th>Partner library</th><th>Date</th><th>Status</th><th>Action</th></tr>
<?php foreach ($requests as $request): ?><tr><td>#<?= (int)$request['id'] ?></td><td><?= e($request['member_name']) ?></td><td><?= e($request['title']) ?></td><td><?= e($request['partner_library']) ?></td><td><?= e($request['requested_on']) ?></td><td><span class="badge st-<?= e($request['status']) ?>"><?= e($request['status']) ?></span></td><td class="actions">
<?php if ($request['status'] === 'pending'): ?><form method="post"><input type="hidden" name="action" value="approve"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><button class="btn-small" type="submit">Approve</button></form><form method="post"><input type="hidden" name="action" value="reject"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><button class="btn-small btn-danger" type="submit">Reject</button></form>
<?php elseif ($request['status'] === 'approved'): ?><form method="post"><input type="hidden" name="action" value="received"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><button class="btn-small" type="submit">Mark received</button></form><?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$requests): ?><tr><td colspan="7">No inter-library requests.</td></tr><?php endif; ?></table></div>
<div class="card form-card"><h2>New inter-library request</h2><form method="post">
<input type="hidden" name="action" value="new"><label for="user_id">Member</label><select id="user_id" name="user_id" required><option value="">- choose a member -</option><?php foreach ($members as $member): ?><option value="<?= (int)$member['id'] ?>"><?= e($member['name']) ?></option><?php endforeach; ?></select>
<label for="title">Book title</label><input type="text" id="title" name="title" maxlength="200" required><label for="partner_library">Partner library</label><input type="text" id="partner_library" name="partner_library" maxlength="200" required><button type="submit" style="margin-top:16px">Send request</button>
</form></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
