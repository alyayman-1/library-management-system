<?php
/**
 * data.php - sample data with optional MySQL-backed users.
 * Column names follow the shared table names: users, books, loans, fines, reservations,
 * interlibrary_requests. In phase 2 these arrays are replaced by MySQL queries.
 */

// users (password for every demo account is: 1234)
$users = [
    ['id' => 1, 'name' => 'Sara Admin',      'email' => 'admin@library.test',     'password' => '1234', 'role' => 'admin',     'status' => 'active'],
    ['id' => 2, 'name' => 'Omar Librarian',  'email' => 'librarian@library.test', 'password' => '1234', 'role' => 'librarian', 'status' => 'active'],
    ['id' => 3, 'name' => 'Mona Member',     'email' => 'member@library.test',    'password' => '1234', 'role' => 'member',    'status' => 'active'],
    ['id' => 4, 'name' => 'Khaled Hassan',   'email' => 'khaled@library.test',    'password' => '1234', 'role' => 'member',    'status' => 'active'],
    ['id' => 5, 'name' => 'Laila Youssef',   'email' => 'laila@library.test',     'password' => '1234', 'role' => 'member',    'status' => 'blocked'],
    ['id' => 6, 'name' => 'Library Director','email' => 'director@library.test',  'password' => '1234', 'role' => 'lib_director', 'status' => 'active'],
];

// Newly registered prototype accounts exist only for this PHP session.
foreach ($_SESSION['registered_users'] ?? [] as $registered_user) {
    $users[] = $registered_user;
}
foreach ($_SESSION['managed_users'] ?? [] as $managed_user) {
    $found = false;
    foreach ($users as &$existing_user) {
        if ((int) $existing_user['id'] === (int) $managed_user['id']) { $existing_user = $managed_user; $found = true; break; }
    }
    unset($existing_user);
    if (!$found) $users[] = $managed_user;
}

$user_storage = 'session';
if ($db = library_db()) {
    try {
        $database_users = $db->query('SELECT id, name, email, password_hash, role, status FROM users ORDER BY id')->fetchAll();
        if ($database_users) {
            $users = $database_users;
            $user_storage = 'database';
            unset($_SESSION['managed_users'], $_SESSION['registered_users']);
        }
    } catch (Throwable $error) {
        // Keep the demo usable if the database exists but its schema is not ready.
    }
}

// books
$books = [
    ['id' => 1, 'title' => 'Clean Code',                 'author' => 'Robert C. Martin',    'isbn' => '9780132350884', 'total_copies' => 5, 'available_copies' => 3, 'category' => 'Programming'],
    ['id' => 2, 'title' => 'Introduction to Algorithms', 'author' => 'Thomas H. Cormen',    'isbn' => '9780262046305', 'total_copies' => 4, 'available_copies' => 0, 'category' => 'Computer Science'],
    ['id' => 3, 'title' => 'Software Engineering',       'author' => 'Ian Sommerville',     'isbn' => '9780133943030', 'total_copies' => 6, 'available_copies' => 4, 'category' => 'Software Engineering'],
    ['id' => 4, 'title' => 'Database System Concepts',   'author' => 'Abraham Silberschatz','isbn' => '9780078022159', 'total_copies' => 3, 'available_copies' => 1, 'category' => 'Databases'],
    ['id' => 5, 'title' => 'Learning PHP, MySQL & JavaScript', 'author' => 'Robin Nixon',   'isbn' => '9781491978917', 'total_copies' => 4, 'available_copies' => 2, 'category' => 'Web Development'],
    ['id' => 6, 'title' => 'The Pragmatic Programmer',   'author' => 'Andrew Hunt',         'isbn' => '9780135957059', 'total_copies' => 2, 'available_copies' => 0, 'category' => 'Programming'],
];
$books = $_SESSION['managed_books'] ?? $books;
if ($db = library_db()) {
    try { $rows = $db->query('SELECT id,title,author,isbn,total_copies,available_copies,category FROM books ORDER BY id')->fetchAll(); if ($rows) $books = $rows; } catch (Throwable $error) {}
}

// loans (status: active, returned, overdue)
$loans = [
    ['id' => 1, 'book_id' => 1, 'user_id' => 3, 'loan_date' => '2026-10-01', 'due_date' => '2026-10-15', 'return_date' => null,         'status' => 'overdue'],
    ['id' => 2, 'book_id' => 3, 'user_id' => 3, 'loan_date' => '2026-10-10', 'due_date' => '2026-10-24', 'return_date' => null,         'status' => 'active'],
    ['id' => 3, 'book_id' => 4, 'user_id' => 4, 'loan_date' => '2026-10-05', 'due_date' => '2026-10-19', 'return_date' => null,         'status' => 'active'],
    ['id' => 4, 'book_id' => 2, 'user_id' => 4, 'loan_date' => '2026-09-20', 'due_date' => '2026-10-04', 'return_date' => '2026-10-09', 'status' => 'returned'],
    ['id' => 5, 'book_id' => 6, 'user_id' => 5, 'loan_date' => '2026-09-28', 'due_date' => '2026-10-12', 'return_date' => null,         'status' => 'overdue'],
];
$loans = $_SESSION['managed_loans'] ?? $loans;
if ($db = library_db()) {
    try {
        $rows = $db->query('SELECT id,book_id,user_id,loan_date,due_date,return_date,status FROM loans ORDER BY id DESC')->fetchAll();
        if ($rows) $loans = $rows;
    } catch (Throwable $error) {}
}
foreach ($loans as &$loan) {
    if ($loan['status'] === 'active' && $loan['due_date'] < date('Y-m-d')) $loan['status'] = 'overdue';
}
unset($loan);

// fines (one loan has zero or one fine)
$fines = [
    ['id' => 1, 'loan_id' => 1, 'user_id' => 3, 'amount' => 6.00,  'status' => 'unpaid'],
    ['id' => 2, 'loan_id' => 4, 'user_id' => 4, 'amount' => 5.00,  'status' => 'paid'],
    ['id' => 3, 'loan_id' => 5, 'user_id' => 5, 'amount' => 15.00, 'status' => 'unpaid'],
];
$fines = $_SESSION['managed_fines'] ?? $fines;
if ($db = library_db()) {
    try { $rows = $db->query('SELECT id,loan_id,user_id,amount,status FROM fines ORDER BY id DESC')->fetchAll(); if ($rows) $fines = $rows; } catch (Throwable $error) {}
}

// reservations (status: waiting, ready, cancelled)
$reservations = [
    ['id' => 1, 'book_id' => 2, 'user_id' => 3, 'reserved_on' => '2026-10-12', 'status' => 'waiting'],
    ['id' => 2, 'book_id' => 6, 'user_id' => 4, 'reserved_on' => '2026-10-14', 'status' => 'waiting'],
    ['id' => 3, 'book_id' => 4, 'user_id' => 3, 'reserved_on' => '2026-10-15', 'status' => 'ready'],
];
$reservations = $_SESSION['managed_reservations'] ?? $reservations;
if ($db = library_db()) {
    try { $rows = $db->query('SELECT id,book_id,user_id,reserved_on,status FROM reservations ORDER BY id DESC')->fetchAll(); if ($rows) $reservations = $rows; } catch (Throwable $error) {}
}

// interlibrary_requests (status: pending, approved, received, rejected)
$interlibrary_requests = [
    ['id' => 1, 'user_id' => 3, 'title' => 'Compilers: Principles and Techniques', 'partner_library' => 'Cairo University Library', 'requested_on' => '2026-10-08', 'status' => 'pending'],
    ['id' => 2, 'user_id' => 4, 'title' => 'Operating System Concepts',              'partner_library' => 'AUC Library',              'requested_on' => '2026-10-03', 'status' => 'approved'],
    ['id' => 3, 'user_id' => 3, 'title' => 'Computer Networks',                      'partner_library' => 'Ain Shams Library',        'requested_on' => '2026-09-25', 'status' => 'received'],
];

// Small lookups used by several pages.
function book_title($book_id)
{
    global $books;
    $b = find_by_id($books, $book_id);
    return $b ? $b['title'] : 'Unknown book';
}

function user_name($user_id)
{
    global $users;
    $u = find_by_id($users, $user_id);
    return $u ? $u['name'] : 'Unknown user';
}
