<?php
require_once __DIR__ . '/../includes/init.php';

if (library_pdo()) {
    echo "Skipped session workflow checks because MySQL is connected.\n";
    exit(0);
}

function check($condition, $label)
{
    if (!$condition) { fwrite(STDERR, "FAIL: {$label}\n"); exit(1); }
    echo "PASS: {$label}\n";
}

$initial_copies = (int)find_by_id($books, 3)['available_copies'];
$loan = checkout_book(3, 3);
check($loan !== null, 'checkout creates a loan');
check($loan['due_date'] === (new DateTimeImmutable())->modify('+14 days')->format('Y-m-d'), 'checkout due date is 14 days later');
check((int)find_by_id($books, 3)['available_copies'] === $initial_copies - 1, 'checkout removes one available copy');

$renewed_due = renew_book_loan((int)$loan['id'], 3);
check($renewed_due === (new DateTimeImmutable($loan['due_date']))->modify('+14 days')->format('Y-m-d'), 'renewal adds 14 days to the due date');
$returned = return_book_loan((int)$loan['id'], (new DateTimeImmutable($renewed_due))->modify('+2 days')->format('Y-m-d'));
check($returned !== null && $returned['amount'] === 6.0, 'return creates a two-day fine of EGP 6');
check((int)find_by_id($books, 3)['available_copies'] === $initial_copies, 'return restores one available copy');

check(create_book_reservation(3, 6), 'member can reserve an unavailable book');
$reservation_id = max(array_column($reservations, 'id'));
check(return_book_loan(5, date('Y-m-d')) !== null, 'return makes a reserved book available');
check(update_book_reservation($reservation_id, 'ready', 2, 'librarian'), 'librarian can mark the reservation ready');
check((int)find_by_id($books, 6)['available_copies'] === 0, 'ready reservation holds the available copy');
$reserved_loan = checkout_book(3, 6);
check($reserved_loan !== null, 'member can check out their ready reservation');
check($reservations[array_search($reservation_id, array_column($reservations, 'id'))]['status'] === 'fulfilled', 'checkout completes the reservation');

echo "Loan workflow checks passed.\n";
