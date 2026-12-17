<?php
// PAGE: Dashboard (one version per role) | Who: admin, librarian, member
require_once __DIR__ . '/includes/init.php';
require_login();

$user = current_user();
$role = $user['role'];

$page_title = ucfirst($role) . ' dashboard';
include __DIR__ . '/includes/header.php';

// quick numbers from the sample data
$total_books   = array_sum(array_column($books, 'total_copies'));
$active_loans  = count(array_filter($loans, fn($l) => $l['status'] !== 'returned'));
$overdue       = count(array_filter($loans, fn($l) => $l['status'] === 'overdue'));
$unpaid_total  = array_sum(array_map(fn($f) => $f['status'] === 'unpaid' ? $f['amount'] : 0, $fines));
$waiting_res   = count(array_filter($reservations, fn($r) => $r['status'] === 'waiting'));
$pending_ill   = count(array_filter($interlibrary_requests, fn($r) => $r['status'] === 'pending'));
?>
<p>Welcome back, <strong><?= e($user['name']) ?></strong>.</p>

<?php if ($role === 'admin'): ?>
    <div class="grid grid-4">
        <div class="card stat"><div class="num"><?= count($books) ?></div><div class="label">Book titles</div></div>
        <div class="card stat"><div class="num"><?= count($users) ?></div><div class="label">Users</div></div>
        <div class="card stat"><div class="num"><?= $active_loans ?></div><div class="label">Open loans</div></div>
        <div class="card stat"><div class="num"><?= number_format($unpaid_total, 2) ?></div><div class="label">Unpaid fines (EGP)</div></div>
    </div>
    <div class="card">
        <h2>Quick actions</h2>
        <div class="actions">
            <a class="btn" href="book_form.php">Add a book</a>
            <a class="btn btn-secondary" href="manage_users.php">Manage users</a>
            <a class="btn btn-secondary" href="fines.php">Manage fines</a>
            <a class="btn btn-secondary" href="reports.php">View reports</a>
        </div>
    </div>

<?php elseif ($role === 'lib_director'): ?>
    <div class="grid grid-4">
        <div class="card stat"><div class="num"><?= count($users) ?></div><div class="label">User accounts</div></div>
        <div class="card stat"><div class="num"><?= count(array_filter($users, fn($u) => $u['status'] === 'active')) ?></div><div class="label">Active accounts</div></div>
        <div class="card stat"><div class="num"><?= count(array_filter($users, fn($u) => $u['status'] === 'blocked')) ?></div><div class="label">Blocked accounts</div></div>
    </div>
    <div class="card"><h2>User management</h2><p>Manage roles and account access for library users.</p><a class="btn" href="manage_users.php">Manage users</a></div>

<?php elseif ($role === 'librarian'): ?>
    <div class="grid grid-4">
        <div class="card stat"><div class="num"><?= $active_loans ?></div><div class="label">Books on loan</div></div>
        <div class="card stat"><div class="num"><?= $overdue ?></div><div class="label">Overdue</div></div>
        <div class="card stat"><div class="num"><?= $waiting_res ?></div><div class="label">Waiting reservations</div></div>
        <div class="card stat"><div class="num"><?= $pending_ill ?></div><div class="label">Pending inter-library</div></div>
    </div>
    <div class="card">
        <h2>Quick actions</h2>
        <div class="actions">
            <a class="btn" href="checkout.php">Check out a book</a>
            <a class="btn" href="return.php">Return a book</a>
            <a class="btn btn-secondary" href="reservations.php">Reservations</a>
            <a class="btn btn-secondary" href="search.php">Search for a member</a>
        </div>
    </div>

<?php else: /* member */ ?>
    <?php
    $my_loans = array_filter($loans, fn($l) => $l['user_id'] === $user['id'] && $l['status'] !== 'returned');
    $my_fines = array_sum(array_map(fn($f) => ($f['user_id'] === $user['id'] && $f['status'] === 'unpaid') ? $f['amount'] : 0, $fines));
    $my_res   = count(array_filter($reservations, fn($r) => $r['user_id'] === $user['id'] && $r['status'] !== 'cancelled'));
    ?>
    <div class="grid grid-4">
        <div class="card stat"><div class="num"><?= count($my_loans) ?></div><div class="label">Books I have</div></div>
        <div class="card stat"><div class="num"><?= $my_res ?></div><div class="label">My reservations</div></div>
        <div class="card stat"><div class="num"><?= number_format($my_fines, 2) ?></div><div class="label">Fines to pay (EGP)</div></div>
    </div>

    <?php if ($my_fines > 0): ?>
        <div class="alert alert-error">You have unpaid fines. <a href="fines.php">Pay them now</a>.</div>
    <?php endif; ?>

    <h2>Books due soon</h2>
    <div class="table-wrap">
        <table>
            <tr><th>Book</th><th>Due date</th><th>Status</th><th></th></tr>
            <?php foreach ($my_loans as $l): ?>
                <tr>
                    <td><?= e(book_title($l['book_id'])) ?></td>
                    <td><?= e($l['due_date']) ?></td>
                    <td><span class="badge st-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
                    <td><a class="btn btn-small" href="renew.php">Renew</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="actions">
        <a class="btn" href="search.php">Search the catalog</a>
        <a class="btn btn-secondary" href="my_loans.php">My loans</a>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
