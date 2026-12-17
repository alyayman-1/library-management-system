<?php
/**
 * api.php - Single Backend JSON API for Library System
 * Handles session, sample data, and all CRUD/actions.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$raw = file_get_contents('php://input');
$_INPUT = json_decode($raw, true);
if (!is_array($_INPUT)) {
    $_INPUT = $_POST;
}

const ROLES_LIST = ['admin', 'librarian', 'member'];

// === SAMPLE DATA (Prototype) ===
$users = [
    ['id' => 1, 'name' => 'Sara Admin',      'email' => 'admin@library.test',     'password' => '1234', 'role' => 'admin',     'status' => 'active'],
    ['id' => 2, 'name' => 'Omar Librarian',  'email' => 'librarian@library.test', 'password' => '1234', 'role' => 'librarian', 'status' => 'active'],
    ['id' => 3, 'name' => 'Mona Member',     'email' => 'member@library.test',    'password' => '1234', 'role' => 'member',    'status' => 'active'],
    ['id' => 4, 'name' => 'Khaled Hassan',   'email' => 'khaled@library.test',    'password' => '1234', 'role' => 'member',    'status' => 'active'],
    ['id' => 5, 'name' => 'Laila Youssef',   'email' => 'laila@library.test',     'password' => '1234', 'role' => 'member',    'status' => 'blocked'],
];

$books = [
    ['id' => 1, 'title' => 'Clean Code',                 'author' => 'Robert C. Martin',     'isbn' => '9780132350884', 'total_copies' => 5, 'available_copies' => 3, 'category' => 'Programming'],
    ['id' => 2, 'title' => 'Introduction to Algorithms', 'author' => 'Thomas H. Cormen',     'isbn' => '9780262046305', 'total_copies' => 4, 'available_copies' => 0, 'category' => 'Computer Science'],
    ['id' => 3, 'title' => 'Software Engineering',       'author' => 'Ian Sommerville',      'isbn' => '9780133943030', 'total_copies' => 6, 'available_copies' => 4, 'category' => 'Software Engineering'],
    ['id' => 4, 'title' => 'Database System Concepts',   'author' => 'Abraham Silberschatz', 'isbn' => '9780078022159', 'total_copies' => 3, 'available_copies' => 1, 'category' => 'Databases'],
    ['id' => 5, 'title' => 'Learning PHP, MySQL & JavaScript', 'author' => 'Robin Nixon',    'isbn' => '9781491978917', 'total_copies' => 4, 'available_copies' => 2, 'category' => 'Web Development'],
    ['id' => 6, 'title' => 'The Pragmatic Programmer',   'author' => 'Andrew Hunt',          'isbn' => '9780135957059', 'total_copies' => 2, 'available_copies' => 0, 'category' => 'Programming'],
];

$loans = [
    ['id' => 1, 'book_id' => 1, 'user_id' => 3, 'loan_date' => '2026-10-01', 'due_date' => '2026-10-15', 'return_date' => null,         'status' => 'overdue'],
    ['id' => 2, 'book_id' => 3, 'user_id' => 3, 'loan_date' => '2026-10-10', 'due_date' => '2026-10-24', 'return_date' => null,         'status' => 'active'],
    ['id' => 3, 'book_id' => 4, 'user_id' => 4, 'loan_date' => '2026-10-05', 'due_date' => '2026-10-19', 'return_date' => null,         'status' => 'active'],
    ['id' => 4, 'book_id' => 2, 'user_id' => 4, 'loan_date' => '2026-09-20', 'due_date' => '2026-10-04', 'return_date' => '2026-10-09', 'status' => 'returned'],
    ['id' => 5, 'book_id' => 6, 'user_id' => 5, 'loan_date' => '2026-09-28', 'due_date' => '2026-10-12', 'return_date' => null,         'status' => 'overdue'],
];

$fines = [
    ['id' => 1, 'loan_id' => 1, 'user_id' => 3, 'amount' => 6.00,  'status' => 'unpaid'],
    ['id' => 2, 'loan_id' => 4, 'user_id' => 4, 'amount' => 5.00,  'status' => 'paid'],
    ['id' => 3, 'loan_id' => 5, 'user_id' => 5, 'amount' => 15.00, 'status' => 'unpaid'],
];

$reservations = [
    ['id' => 1, 'book_id' => 2, 'user_id' => 3, 'reserved_on' => '2026-10-12', 'status' => 'waiting'],
    ['id' => 2, 'book_id' => 6, 'user_id' => 4, 'reserved_on' => '2026-10-14', 'status' => 'waiting'],
    ['id' => 3, 'book_id' => 4, 'user_id' => 3, 'reserved_on' => '2026-10-15', 'status' => 'ready'],
];

$interlibrary_requests = [
    ['id' => 1, 'user_id' => 3, 'title' => 'Compilers: Principles and Techniques', 'partner_library' => 'Cairo University Library', 'requested_on' => '2026-10-08', 'status' => 'pending'],
    ['id' => 2, 'user_id' => 4, 'title' => 'Operating System Concepts',              'partner_library' => 'AUC Library',              'requested_on' => '2026-10-03', 'status' => 'approved'],
    ['id' => 3, 'user_id' => 3, 'title' => 'Computer Networks',                      'partner_library' => 'Ain Shams Library',        'requested_on' => '2026-09-25', 'status' => 'received'],
];

// === HELPERS ===
function current_user() { return $_SESSION['user'] ?? null; }
function json_ok($data = [], $message = '') {
    echo json_encode(array_merge(['success' => true, 'message' => $message], $data));
    exit;
}
function json_error($error, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $error]);
    exit;
}
function find_by_id($rows, $id) {
    foreach ($rows as $r) { if ((int)$r['id'] === (int)$id) return $r; }
    return null;
}
function book_title($id) {
    global $books;
    $b = find_by_id($books, $id);
    return $b ? $b['title'] : 'Unknown book';
}
function user_name($id) {
    global $users;
    $u = find_by_id($users, $id);
    return $u ? $u['name'] : 'Unknown user';
}

$action = $_GET['action'] ?? $_INPUT['action'] ?? 'init';

// === ACTION HANDLERS ===
switch ($action) {
    case 'init':
        $user = current_user();
        // Enrich loans
        $enriched_loans = [];
        foreach ($loans as $l) {
            $l['book_title'] = book_title($l['book_id']);
            $l['user_name']  = user_name($l['user_id']);
            $enriched_loans[] = $l;
        }
        // Enrich fines
        $enriched_fines = [];
        foreach ($fines as $f) {
            $l = find_by_id($loans, $f['loan_id']);
            $f['book_title'] = $l ? book_title($l['book_id']) : '-';
            $f['user_name']  = user_name($f['user_id']);
            $enriched_fines[] = $f;
        }
        // Enrich reservations
        $enriched_res = [];
        foreach ($reservations as $r) {
            $r['book_title'] = book_title($r['book_id']);
            $r['user_name']  = user_name($r['user_id']);
            $enriched_res[] = $r;
        }
        // Enrich interlibrary
        $enriched_ill = [];
        foreach ($interlibrary_requests as $ir) {
            $ir['user_name'] = user_name($ir['user_id']);
            $enriched_ill[] = $ir;
        }

        json_ok([
            'user'         => $user,
            'users'        => $users,
            'books'        => $books,
            'loans'        => $enriched_loans,
            'fines'        => $enriched_fines,
            'reservations' => $enriched_res,
            'interlibrary' => $enriched_ill,
            'roles'        => ROLES_LIST
        ]);
        break;

    case 'login':
        $email    = trim($_INPUT['email'] ?? '');
        $password = $_INPUT['password'] ?? '';
        foreach ($users as $u) {
            if (strcasecmp($u['email'], $email) === 0 && $u['password'] === $password) {
                if ($u['status'] === 'blocked') {
                    json_error('This account is blocked. Please contact the library.');
                }
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
                json_ok(['user' => $_SESSION['user']], 'Logged in successfully.');
            }
        }
        json_error('Invalid email or password.');
        break;

    case 'switch_role': // For quick demo switching
        $role = $_INPUT['role'] ?? 'admin';
        foreach ($users as $u) {
            if ($u['role'] === $role) {
                $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
                json_ok(['user' => $_SESSION['user']], 'Switched role to ' . $role);
            }
        }
        json_error('Role not found.');
        break;

    case 'logout':
        $_SESSION = [];
        session_destroy();
        json_ok([], 'Logged out.');
        break;

    case 'register':
        $name     = trim($_INPUT['name'] ?? '');
        $email    = trim($_INPUT['email'] ?? '');
        $password = $_INPUT['password'] ?? '';
        $confirm  = $_INPUT['confirm'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Valid name and email required.');
        if (strlen($password) < 4 || $password !== $confirm) json_error('Password must be 4+ characters and match confirmation.');
        json_ok([], 'Account created (prototype). You can now log in.');
        break;

    case 'save_book':
        $title = trim($_INPUT['title'] ?? '');
        $author = trim($_INPUT['author'] ?? '');
        if ($title === '' || $author === '') json_error('Title and author are required.');
        json_ok([], 'Book saved successfully (prototype).');
        break;

    case 'delete_book':
        json_ok([], 'Book deleted (prototype - nothing removed from sample data).');
        break;

    case 'checkout_book':
        $user_id = (int)($_INPUT['user_id'] ?? 0);
        $book_id = (int)($_INPUT['book_id'] ?? 0);
        $b = find_by_id($books, $book_id);
        $u = find_by_id($users, $user_id);
        if (!$b || !$u) json_error('Please select both a valid member and a book.');
        $due = date('Y-m-d', strtotime('+14 days'));
        json_ok([], 'Checked out "' . $b['title'] . '" to ' . $u['name'] . '. Due date: ' . $due . ' (prototype).');
        break;

    case 'return_book':
        $loan_id = (int)($_INPUT['loan_id'] ?? 0);
        $l = find_by_id($loans, $loan_id);
        if (!$l) json_error('Loan not found.');
        $late_days = max(0, (int)floor((strtotime(date('Y-m-d')) - strtotime($l['due_date'])) / 86400));
        $msg = 'Returned "' . book_title($l['book_id']) . '". ' . ($late_days > 0 ? "It is {$late_days} day(s) late: fine of " . number_format($late_days * 3.00, 2) . " EGP created (prototype)." : "Returned on time, no fine.");
        json_ok([], $msg);
        break;

    case 'renew_loan':
        $loan_id = (int)($_INPUT['loan_id'] ?? 0);
        $l = find_by_id($loans, $loan_id);
        if (!$l) json_error('Loan not found.');
        if ($l['status'] === 'overdue') json_error('Overdue books cannot be renewed.');
        $new_due = date('Y-m-d', strtotime($l['due_date'] . ' +14 days'));
        json_ok([], 'Renewed "' . book_title($l['book_id']) . '". New due date: ' . $new_due . ' (prototype).');
        break;

    case 'pay_fine':
        json_ok([], 'Payment processed. Fine marked as paid (prototype).');
        break;

    case 'waive_fine':
        json_ok([], 'Fine successfully waived (prototype).');
        break;

    case 'mark_fine_paid':
        json_ok([], 'Fine marked as paid (prototype).');
        break;

    case 'reserve_book':
        $book_id = (int)($_INPUT['book_id'] ?? 0);
        json_ok([], 'Reserved "' . book_title($book_id) . '" (prototype).');
        break;

    case 'cancel_reservation':
        json_ok([], 'Reservation cancelled (prototype).');
        break;

    case 'ready_reservation':
        json_ok([], 'Marked as ready for pickup. Member notified (prototype).');
        break;

    case 'save_ill':
        $title = trim($_INPUT['title'] ?? '');
        $partner = trim($_INPUT['partner_library'] ?? '');
        if ($title === '' || $partner === '') json_error('Book title and partner library are required.');
        json_ok([], 'Request sent to ' . htmlspecialchars($partner) . ' (prototype).');
        break;

    case 'ill_action':
        $type = $_INPUT['type'] ?? 'approve';
        json_ok([], 'Inter-library request marked as ' . htmlspecialchars($type) . ' (prototype).');
        break;

    case 'save_user_role':
        json_ok([], 'User role updated (prototype).');
        break;

    case 'toggle_user_block':
        $status = $_INPUT['status'] ?? 'block';
        json_ok([], 'User ' . ($status === 'block' ? 'blocked' : 'unblocked') . ' (prototype).');
        break;

    case 'add_user':
        $name = trim($_INPUT['name'] ?? '');
        $email = trim($_INPUT['email'] ?? '');
        if ($name === '' || $email === '') json_error('Name and email required.');
        json_ok([], 'User added successfully (prototype).');
        break;

    case 'update_account':
        $name = trim($_INPUT['name'] ?? '');
        if ($name === '') json_error('Name cannot be empty.');
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['name'] = $name;
        }
        json_ok([], 'Account details updated (prototype).');
        break;

    default:
        json_error('Unknown action: ' . htmlspecialchars($action));
}
