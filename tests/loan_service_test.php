<?php
require_once __DIR__ . '/../includes/loan_service.php';

function check($condition, $message) {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
    echo "PASS: $message\n";
}

$books = [['id'=>1,'title'=>'Test Book','total_copies'=>2,'available_copies'=>1]];
$loans = [];
$fines = [];
$borrow = circulation_checkout($books, $loans, 1, 7, '2026-12-01');
check($borrow['success'] && $borrow['loan']['loan_date'] === '2026-12-01', 'borrowing creates a loan with the selected loan date');
check($borrow['loan']['due_date'] === '2026-12-15', 'checkout due date is 14 days after loan date');
check($books[0]['available_copies'] === 0, 'checkout decreases available copies');

$noCopy = circulation_checkout($books, $loans, 1, 8, '2026-12-01');
check(!$noCopy['success'], 'checkout is rejected when no copies are available');

$return = circulation_return($books, $loans, $fines, $borrow['loan']['id'], '2026-12-18');
check($return['success'] && $return['loan']['status'] === 'returned', 'return marks the loan as returned');
check($return['late_days'] === 3 && $return['fine']['amount'] === 9.0, 'late return calculates fine at 3 EGP per day');
check($books[0]['available_copies'] === 1, 'return restores one available copy');
$again = circulation_return($books, $loans, $fines, $borrow['loan']['id'], '2026-12-19');
check(!$again['success'], 'a loan cannot be returned twice');

$onTimeBooks = [['id'=>2,'total_copies'=>1,'available_copies'=>0]];
$onTimeLoans = [['id'=>2,'book_id'=>2,'user_id'=>9,'loan_date'=>'2026-12-01','due_date'=>'2026-12-15','return_date'=>null,'status'=>'active']];
$onTimeFines = [];
$onTime = circulation_return($onTimeBooks, $onTimeLoans, $onTimeFines, 2, '2026-12-15');
check($onTime['success'] && $onTime['late_days'] === 0 && $onTime['fine'] === null, 'on-time return does not create a fine');

$renewLoans = [['id'=>3,'book_id'=>1,'user_id'=>7,'loan_date'=>'2026-12-01','due_date'=>'2026-12-15','return_date'=>null,'status'=>'active']];
$renew = circulation_renew($renewLoans, 3, 7);
check($renew['success'] && $renew['loan']['due_date'] === '2026-12-29', 'renewal extends due date by another 14 days');
$wrongMember = circulation_renew($renewLoans, 3, 99);
check(!$wrongMember['success'], 'a member cannot renew another member loan');
$overdueLoans = [['id'=>4,'book_id'=>1,'user_id'=>7,'loan_date'=>'2026-11-01','due_date'=>'2026-11-15','return_date'=>null,'status'=>'overdue']];
check(!circulation_renew($overdueLoans, 4, 7)['success'], 'overdue loan cannot be renewed');

echo "All circulation tests passed.\n";
