<?php
/**
 * init.php - loaded by every page.
 * Starts the session, holds the role menus and small helper functions.
 * Role names are the SHARED NAMES from the task sheet: admin, librarian, member.
 */
session_start();

// Connect to the optional MySQL database. The prototype still works with session data
// when MySQL is not running or the database has not been imported yet.
function library_pdo()
{
    static $connection = false;
    if ($connection !== false) return $connection;
    $dsn = getenv('LIBRARY_DSN') ?: getenv('LIBRARY_DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=library_db;charset=utf8mb4';
    $user = getenv('LIBRARY_USER') ?: getenv('LIBRARY_DB_USER') ?: 'root';
    $password = getenv('LIBRARY_PASSWORD') ?: getenv('LIBRARY_DB_PASSWORD') ?: '';
    try {
        $connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);
    } catch (Throwable $error) {
        $connection = null;
    }
    return $connection;
}

// The three roles (shared names)
const ROLES_LIST = ['admin', 'lib_director', 'librarian', 'member'];

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/loan_service.php';

// Prototype input rules: store email addresses in lowercase and allow only
// letters, numbers, periods, and the required @ separator.
function normalize_email_address($email)
{
    return strtolower(trim((string) $email));
}

function valid_library_email($email)
{
    $email = normalize_email_address($email);
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && preg_match('/^[a-z0-9]+(?:\.[a-z0-9]+)*@[a-z0-9]+(?:\.[a-z0-9]+)+$/D', $email) === 1;
}

function input_character_count($value)
{
    $value = (string) $value;
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

// Fine policy: EGP 3 per calendar day overdue, rounded to two decimals.
function calculate_fine_amount($due_date, $returned_on = null, $daily_rate = 3.00)
{
    $due = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $due_date);
    $returned = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($returned_on ?: date('Y-m-d')));
    if (!$due || !$returned || $due->format('Y-m-d') !== $due_date || $returned->format('Y-m-d') !== ($returned_on ?: date('Y-m-d'))) return 0.0;
    $days = max(0, (int) $due->diff($returned)->format('%r%a'));
    return round($days * max(0, (float) $daily_rate), 2);
}

function checkout_book(int $user_id, int $book_id)
{
    global $books, $loans, $reservations;
    $loan_date = date('Y-m-d');
    $due_date = (new DateTimeImmutable($loan_date))->modify('+14 days')->format('Y-m-d');
    if ($db = library_pdo()) {
        try {
            $db->beginTransaction();
            $ready = $db->prepare("SELECT id FROM reservations WHERE user_id=? AND book_id=? AND status='ready' LIMIT 1 FOR UPDATE");
            $ready->execute([$user_id,$book_id]); $reservation_id = $ready->fetchColumn();
            if ($reservation_id) $db->prepare("UPDATE reservations SET status='fulfilled' WHERE id=?")->execute([$reservation_id]);
            else {
                $update = $db->prepare('UPDATE books SET available_copies=available_copies-1 WHERE id=? AND available_copies>0');
                $update->execute([$book_id]);
                if ($update->rowCount() !== 1) { $db->rollBack(); return null; }
            }
            $insert = $db->prepare("INSERT INTO loans (book_id,user_id,loan_date,due_date,status) VALUES (?,?,?,?, 'active')");
            $insert->execute([$book_id,$user_id,$loan_date,$due_date]);
            $loan_id = (int)$db->lastInsertId();
            $db->commit();
            return ['id'=>$loan_id,'loan_date'=>$loan_date,'due_date'=>$due_date];
        } catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); return null; }
    }
    $reservation_index=null;
    foreach($reservations as $i=>$reservation) if((int)$reservation['user_id']===$user_id&&(int)$reservation['book_id']===$book_id&&$reservation['status']==='ready'){$reservation_index=$i;break;}
    $checked_out = $reservation_index !== null;
    if($checked_out) $reservations[$reservation_index]['status']='fulfilled';
    else foreach ($books as &$book) if ((int)$book['id'] === $book_id && (int)$book['available_copies'] > 0) { $book['available_copies']--; $checked_out = true; break; }
    unset($book);
    if (!$checked_out) return null;
    $loan_id = $loans ? max(array_column($loans, 'id')) + 1 : 1;
    $loans[] = ['id'=>$loan_id,'book_id'=>$book_id,'user_id'=>$user_id,'loan_date'=>$loan_date,'due_date'=>$due_date,'return_date'=>null,'status'=>'active'];
    $_SESSION['managed_books'] = $books;
    $_SESSION['managed_loans'] = $loans;
    $_SESSION['managed_reservations'] = $reservations;
    return ['id'=>$loan_id,'loan_date'=>$loan_date,'due_date'=>$due_date];
}

function return_book_loan(int $loan_id, $return_date = null)
{
    global $books, $loans, $fines;
    $return_date = $return_date ?: date('Y-m-d');
    if ($db = library_pdo()) {
        try {
            $db->beginTransaction();
            $query = $db->prepare('SELECT * FROM loans WHERE id=? FOR UPDATE'); $query->execute([$loan_id]); $loan = $query->fetch();
            if (!$loan || $loan['status'] === 'returned') { $db->rollBack(); return null; }
            $amount = calculate_fine_amount($loan['due_date'], $return_date);
            $db->prepare("UPDATE loans SET return_date=?,status='returned' WHERE id=?")->execute([$return_date,$loan_id]);
            $db->prepare('UPDATE books SET available_copies=LEAST(total_copies,available_copies+1) WHERE id=?')->execute([$loan['book_id']]);
            if ($amount > 0) $db->prepare("INSERT INTO fines (loan_id,user_id,amount,status) VALUES (?,?,?,'unpaid') ON DUPLICATE KEY UPDATE amount=VALUES(amount),status='unpaid'")->execute([$loan_id,$loan['user_id'],$amount]);
            $db->commit();
            return ['loan'=>$loan,'amount'=>$amount,'return_date'=>$return_date];
        } catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); return null; }
    }
    $index = null; foreach ($loans as $key=>$loan) if ((int)$loan['id'] === $loan_id) { $index=$key; break; }
    if ($index === null || $loans[$index]['status'] === 'returned') return null;
    $loan = $loans[$index]; $amount = calculate_fine_amount($loan['due_date'], $return_date);
    $loans[$index]['status']='returned'; $loans[$index]['return_date']=$return_date;
    foreach ($books as &$book) if ((int)$book['id'] === (int)$loan['book_id']) { $book['available_copies']=min((int)$book['total_copies'],(int)$book['available_copies']+1); break; }
    unset($book);
    if ($amount > 0) {
        $fine_index=null; foreach ($fines as $key=>$fine) if ((int)$fine['loan_id']===$loan_id) {$fine_index=$key;break;}
        if ($fine_index===null) $fines[]=['id'=>$fines?max(array_column($fines,'id'))+1:1,'loan_id'=>$loan_id,'user_id'=>$loan['user_id'],'amount'=>$amount,'status'=>'unpaid'];
        else {$fines[$fine_index]['amount']=$amount;$fines[$fine_index]['status']='unpaid';}
    }
    $_SESSION['managed_books']=$books; $_SESSION['managed_loans']=$loans; $_SESSION['managed_fines']=$fines;
    return ['loan'=>$loan,'amount'=>$amount,'return_date'=>$return_date];
}

function renew_book_loan(int $loan_id, int $user_id)
{
    global $loans;
    if ($db = library_pdo()) {
        try {
            $query=$db->prepare('SELECT * FROM loans WHERE id=? AND user_id=?'); $query->execute([$loan_id,$user_id]); $loan=$query->fetch();
            if (!$loan || $loan['status']==='returned' || $loan['due_date'] < date('Y-m-d')) return null;
            if ($loan['status'] === 'overdue') return null;
            $new_due=(new DateTimeImmutable($loan['due_date']))->modify('+14 days')->format('Y-m-d');
            $db->prepare("UPDATE loans SET due_date=?,status='active' WHERE id=?")->execute([$new_due,$loan_id]);
            return $new_due;
        } catch (Throwable $error) { return null; }
    }
    foreach ($loans as &$loan) {
        if ((int)$loan['id'] !== $loan_id || (int)$loan['user_id'] !== $user_id || $loan['status']==='returned' || $loan['due_date'] < date('Y-m-d')) continue;
        if ($loan['status'] === 'overdue') { unset($loan); return null; }
        $new_due=(new DateTimeImmutable($loan['due_date']))->modify('+14 days')->format('Y-m-d');
        $loan['due_date']=$new_due; $loan['status']='active'; $_SESSION['managed_loans']=$loans; unset($loan); return $new_due;
    }
    unset($loan); return null;
}

function create_book_reservation(int $user_id, int $book_id)
{
    global $books, $reservations;
    $book=find_by_id($books,$book_id);
    if (!$book || (int)$book['available_copies']>0) return false;
    if ($db=library_pdo()) {
        try { $check=$db->prepare("SELECT id FROM reservations WHERE user_id=? AND book_id=? AND status IN ('waiting','ready')");$check->execute([$user_id,$book_id]);if($check->fetch())return false;
            $stmt=$db->prepare("INSERT INTO reservations (book_id,user_id,reserved_on,status) VALUES (?,?,CURDATE(),'waiting')");$stmt->execute([$book_id,$user_id]);return true;
        } catch(Throwable $error){return false;}
    }
    foreach($reservations as $r) if((int)$r['user_id']===$user_id&&(int)$r['book_id']===$book_id&&in_array($r['status'],['waiting','ready'],true))return false;
    $reservations[]=['id'=>$reservations?max(array_column($reservations,'id'))+1:1,'book_id'=>$book_id,'user_id'=>$user_id,'reserved_on'=>date('Y-m-d'),'status'=>'waiting'];
    $_SESSION['managed_reservations']=$reservations;return true;
}

function book_has_ready_reservation(int $book_id)
{
    global $reservations;
    foreach($reservations as $reservation) if((int)$reservation['book_id']===$book_id&&$reservation['status']==='ready') return true;
    return false;
}

function update_book_reservation(int $reservation_id, string $action, int $actor_id, string $actor_role)
{
    global $books,$reservations;
    if($db=library_pdo()){
        try{
            $db->beginTransaction();$stmt=$db->prepare('SELECT * FROM reservations WHERE id=? FOR UPDATE');$stmt->execute([$reservation_id]);$r=$stmt->fetch();
            if(!$r||($actor_role==='member'&&(int)$r['user_id']!==$actor_id)||!in_array($action,['cancel','ready'],true)||($action==='ready'&&($actor_role!=='librarian'||$r['status']!=='waiting'))||($action==='cancel'&&!in_array($r['status'],['waiting','ready'],true))){$db->rollBack();return false;}
            if($action==='ready'){$u=$db->prepare('UPDATE books SET available_copies=available_copies-1 WHERE id=? AND available_copies>0');$u->execute([$r['book_id']]);if($u->rowCount()!==1){$db->rollBack();return false;}$status='ready';}
            else{$status='cancelled';if($r['status']==='ready')$db->prepare('UPDATE books SET available_copies=LEAST(total_copies,available_copies+1) WHERE id=?')->execute([$r['book_id']]);}
            $db->prepare('UPDATE reservations SET status=? WHERE id=?')->execute([$status,$reservation_id]);$db->commit();return true;
        }catch(Throwable $error){if($db->inTransaction())$db->rollBack();return false;}
    }
    $idx=null;foreach($reservations as $i=>$r)if((int)$r['id']===$reservation_id){$idx=$i;break;}
    if($idx===null||($actor_role==='member'&&(int)$reservations[$idx]['user_id']!==$actor_id))return false;
    if($action==='ready'){
        if($actor_role!=='librarian'||$reservations[$idx]['status']!=='waiting')return false;
        foreach($books as &$book)if((int)$book['id']===(int)$reservations[$idx]['book_id']&&(int)$book['available_copies']>0){$book['available_copies']--;$reservations[$idx]['status']='ready';break;}unset($book);
        if($reservations[$idx]['status']!=='ready')return false;
    }elseif($action==='cancel'){
        if(!in_array($reservations[$idx]['status'],['waiting','ready'],true))return false;
        if($reservations[$idx]['status']==='ready')foreach($books as &$book)if((int)$book['id']===(int)$reservations[$idx]['book_id']){$book['available_copies']=min((int)$book['total_copies'],(int)$book['available_copies']+1);break;}unset($book);
        $reservations[$idx]['status']='cancelled';
    }else return false;
    $_SESSION['managed_books']=$books;$_SESSION['managed_reservations']=$reservations;return true;
}

function save_users(array $users)
{
    $db = library_pdo();
    if (!$db) {
        $_SESSION['managed_users'] = array_values($users);
        return 'session';
    }
    $statement = $db->prepare('INSERT INTO users (id, name, email, password_hash, role, status) VALUES (:id, :name, :email, :password_hash, :role, :status) ON DUPLICATE KEY UPDATE name=VALUES(name), email=VALUES(email), password_hash=VALUES(password_hash), role=VALUES(role), status=VALUES(status)');
    $db->beginTransaction();
    try {
        foreach ($users as $user) {
            $password_hash = $user['password_hash'] ?? password_hash((string)($user['password'] ?? '1234'), PASSWORD_DEFAULT);
            $statement->execute([
                ':id'=>(int)$user['id'], ':name'=>$user['name'], ':email'=>normalize_email_address($user['email']),
                ':password_hash'=>$password_hash, ':role'=>$user['role'], ':status'=>$user['status'],
            ]);
        }
        $db->commit();
        unset($_SESSION['managed_users'], $_SESSION['registered_users']);
        return 'database';
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        return 'failed';
    }
}

function store_registered_user(array $user)
{
    $db = library_pdo();
    if (!$db) {
        $_SESSION['registered_users'][normalize_email_address($user['email'])] = $user;
        return true;
    }
    try {
        $statement = $db->prepare('INSERT INTO users (name,email,password_hash,role,status) VALUES (:name,:email,:password_hash,:role,:status)');
        $statement->execute([
            ':name'=>$user['name'], ':email'=>normalize_email_address($user['email']),
            ':password_hash'=>$user['password_hash'], ':role'=>'member', ':status'=>'active',
        ]);
        return true;
    } catch (Throwable $error) {
        return false;
    }
}

function user_save_message($result, $action)
{
    if ($result === 'failed') return null;
    if ($result === 'database') return $action . ' and saved to the library database.';
    return $action . ' for this browser session only. Start MySQL and import the database schema to share accounts across browsers.';
}

function save_fines(array $fines)
{
    if ($db = library_pdo()) {
        try {
            $statement = $db->prepare('UPDATE fines SET status=:status WHERE id=:id');
            foreach ($fines as $fine) $statement->execute([':status'=>$fine['status'], ':id'=>(int)$fine['id']]);
            unset($_SESSION['managed_fines']);
            return 'database';
        } catch (Throwable $error) { return 'failed'; }
    }
    $_SESSION['managed_fines'] = array_values($fines);
    return 'session';
}

function can_manage_user(array $actor, array $target)
{
    return in_array($actor['role'] ?? '', ['admin', 'lib_director'], true)
        && (int)($actor['id'] ?? 0) !== (int)($target['id'] ?? -1)
        && ($target['role'] ?? '') !== 'lib_director'
        && (($target['role'] ?? '') !== 'admin' || ($actor['role'] ?? '') === 'lib_director');
}

function public_registration_role()
{
    return 'member';
}

/* ---------- helpers ---------- */

// Escape text before printing it in HTML (protects against XSS).
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// The logged-in user (array) or null.
function current_user()
{
    return $_SESSION['user'] ?? null;
}

// True when the form on the page was submitted.
function posted()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// Block a page: not logged in -> login page, wrong role -> "access denied" screen.
function require_login(array $allowed_roles = [])
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($allowed_roles && !in_array($user['role'], $allowed_roles, true)) {
        http_response_code(403);
        $page_title = 'Access denied';
        include __DIR__ . '/header.php';
        echo '<div class="alert alert-error">You do not have permission to open this page.</div>';
        echo '<p><a class="btn" href="dashboard.php">Back to dashboard</a></p>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

/* ---------- menus (one per role) ----------
 * Each item: [label, file, feature from the shared names]
 * The menu is drawn on every page by header.php.
 */
function menu_for($role)
{
    $menus = [
        'admin' => [
            ['Dashboard',     'dashboard.php',    'Dashboard'],
            ['Manage books',  'books.php',        'manage books'],
            ['Manage users',  'manage_users.php', 'manage users'],
            ['Manage fines',  'fines.php',        'manage fines'],
            ['Reports',       'reports.php',      'reports'],
            ['All loans',     'all_loans.php',    'reports'],
        ],
        'lib_director' => [
            ['Dashboard', 'dashboard.php', 'Dashboard'],
            ['Manage users', 'manage_users.php', 'manage users'],
        ],
        'librarian' => [
            ['Dashboard',          'dashboard.php',    'Dashboard'],
            ['Checkout',           'checkout.php',     'checkout and return'],
            ['Return',             'return.php',       'checkout and return'],
            ['All loans',          'all_loans.php',    'checkout and return'],
            ['Reservations',       'reservations.php', 'manage reservations'],
            ['Search (assist)',    'search.php',       'assist search'],
            ['Inter-library loans','interlibrary.php', 'inter-library loans'],
        ],
        'member' => [
            ['Dashboard',  'dashboard.php',    'Dashboard'],
            ['Search catalog', 'search.php',   'search catalog'],
            ['Reserve',    'reservations.php', 'reserve'],
            ['My loans',   'my_loans.php',     'my account'],
            ['Renew',      'renew.php',        'renew'],
            ['Pay fines',  'fines.php',        'pay fines'],
            ['My account', 'my_account.php',   'my account'],
        ],
    ];
    return $menus[$role] ?? [];
}

// Pages that belong under a menu item (so the menu item stays highlighted).
function menu_family()
{
    return [
        'books.php' => ['book_form.php'],
    ];
}

// Find helpers for the sample data.
function find_by_id(array $rows, $id)
{
    foreach ($rows as $row) {
        if ((int)$row['id'] === (int)$id) {
            return $row;
        }
    }
    return null;
}
