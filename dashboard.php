<?php
// PAGE: Dashboard (one version per role) | Who: admin, librarian, member
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/database.php';
require_login();

$user = current_user();
$role = $user['role'];

$page_title = ucfirst($role) . ' dashboard';
// Dashboard statistics and member loan lists reflect the live database.
try { $conn = library_db(); } catch (Throwable $error) {
    error_log('Library database connection failed: ' . $error->getMessage());
    http_response_code(503); $page_title = ucfirst($role) . ' dashboard';
    include __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">MySQL is unavailable. Start MySQL in XAMPP and import database/library_db.sql to load dashboard data.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}
$books = $conn->query('SELECT id,title,author,isbn,total_copies,available_copies FROM books')->fetch_all(MYSQLI_ASSOC);
$user_columns = library_db_columns($conn, 'users');
$user_status = in_array('status', $user_columns, true) ? 'status' : "'active' AS status";
$users = $conn->query('SELECT id,name,email,role,' . $user_status . ' FROM users')->fetch_all(MYSQLI_ASSOC);
$loan_date_column = library_db_column($conn, 'loans', ['loan_date', 'checkout_date']);
$loans = $conn->query('SELECT id,book_id,user_id,`' . $loan_date_column . '` AS loan_date,due_date,return_date,status FROM loans')->fetch_all(MYSQLI_ASSOC);
$fine_columns = library_db_columns($conn, 'fines');
$fine_user_column = in_array('user_id', $fine_columns, true) ? 'f.user_id' : 'l.user_id';
$fine_status = in_array('status', $fine_columns, true) ? 'f.status' : "IF(f.paid=1,'paid','unpaid')";
$fines = $conn->query('SELECT f.id,f.loan_id,' . $fine_user_column . ' AS user_id,f.amount,' . $fine_status . ' AS status FROM fines f LEFT JOIN loans l ON l.id=f.loan_id')->fetch_all(MYSQLI_ASSOC);
$reservation_date_column = library_db_column($conn, 'reservations', ['reserved_on', 'reserved_date']);
$reservations = $conn->query('SELECT id,book_id,user_id,`' . $reservation_date_column . '` AS reserved_on,status FROM reservations')->fetch_all(MYSQLI_ASSOC);
$request_columns = library_db_columns($conn, 'interlibrary_requests');
$request_date_column = in_array('requested_on', $request_columns, true) ? 'requested_on' : 'id';
$interlibrary_requests = $conn->query('SELECT id,user_id,title,partner_library,requested_on,status FROM interlibrary_requests')->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/includes/header.php';

// quick numbers from the database
$total_books   = array_sum(array_column($books, 'total_copies'));
$active_loans  = count(array_filter($loans, fn($l) => $l['status'] !== 'returned'));
$overdue       = count(array_filter($loans, fn($l) => $l['status'] === 'overdue'));
$unpaid_total  = array_sum(array_map(fn($f) => $f['status'] === 'unpaid' ? $f['amount'] : 0, $fines));
$waiting_res   = count(array_filter($reservations, fn($r) => $r['status'] === 'waiting'));
$pending_ill   = count(array_filter($interlibrary_requests, fn($r) => $r['status'] === 'pending'));
?>
<section class="hero">
    <div>
        <div class="eyebrow"><?= e($page_title) ?></div>
        <h1>Welcome back, <?= e(explode(' ', trim($user['name']))[0]) ?>.</h1>
        <?php [$target, $action] = match ($role) {
            'admin' => ['books.php', 'Manage books'],
            'librarian' => ['all_loans.php', 'View all loans'],
            default => ['search.php', 'Browse catalog'],
        }; ?>
        <a class="btn" href="<?= $target ?>"><?= $action ?> &nbsp; &rarr;</a>
    </div>
    <img src="assets/reading.svg" alt="">
</section>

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
            <a class="btn btn-secondary" href="interlibrary.php">Inter-library requests</a>
            <a class="btn btn-secondary" href="search.php">Search for a member</a>
        </div>
    </div>

<?php else: /* member */ ?>
    <?php
    $my_loans = array_filter($loans, fn($l) => (int)$l['user_id'] === (int)$user['id'] && $l['status'] !== 'returned');
    $my_fines = array_sum(array_map(fn($f) => ((int)$f['user_id'] === (int)$user['id'] && $f['status'] === 'unpaid') ? $f['amount'] : 0, $fines));
    $my_res   = count(array_filter($reservations, fn($r) => (int)$r['user_id'] === (int)$user['id'] && $r['status'] !== 'cancelled'));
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
        <a class="btn btn-secondary" href="reservations.php">Manage my reservations</a>
        <a class="btn btn-secondary" href="my_loans.php">My loans</a>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
