<?php
/**
 * Loan circulation rules for the current session-based prototype.
 * The functions operate on arrays so they can be unit-tested without MySQL.
 */
const LOAN_PERIOD_DAYS = 14;
const FINE_PER_DAY = 3.00;

function circulation_date($date = null)
{
    return $date instanceof DateTimeImmutable
        ? $date
        : new DateTimeImmutable($date ?: 'today');
}

function circulation_due_date($loanDate)
{
    return circulation_date($loanDate)->modify('+' . LOAN_PERIOD_DAYS . ' days')->format('Y-m-d');
}

function circulation_late_days($dueDate, $returnDate)
{
    $days = (int) circulation_date($dueDate)->diff(circulation_date($returnDate))->format('%r%a');
    return max(0, $days);
}

function circulation_checkout(array &$books, array &$loans, $bookId, $userId, $today = null)
{
    $bookIndex = null;
    foreach ($books as $i => $book) {
        if ((int)$book['id'] === (int)$bookId) { $bookIndex = $i; break; }
    }
    if ($bookIndex === null) return ['success' => false, 'error' => 'Book not found.'];
    if ((int)$books[$bookIndex]['available_copies'] < 1) return ['success' => false, 'error' => 'No copies available. Offer a reservation instead.'];

    $loanDate = circulation_date($today)->format('Y-m-d');
    $nextId = 1;
    foreach ($loans as $loan) $nextId = max($nextId, (int)$loan['id'] + 1);

    $loan = [
        'id' => $nextId,
        'book_id' => (int)$bookId,
        'user_id' => (int)$userId,
        'loan_date' => $loanDate,
        'due_date' => circulation_due_date($loanDate),
        'return_date' => null,
        'status' => 'active',
    ];
    $loans[] = $loan;
    $books[$bookIndex]['available_copies']--;
    return ['success' => true, 'loan' => $loan];
}

function circulation_return(array &$books, array &$loans, array &$fines, $loanId, $today = null)
{
    $loanIndex = null;
    foreach ($loans as $i => $loan) {
        if ((int)$loan['id'] === (int)$loanId) { $loanIndex = $i; break; }
    }
    if ($loanIndex === null) return ['success' => false, 'error' => 'Loan not found.'];
    if ($loans[$loanIndex]['status'] === 'returned' || !empty($loans[$loanIndex]['return_date'])) {
        return ['success' => false, 'error' => 'This loan has already been returned.'];
    }

    $returnDate = circulation_date($today)->format('Y-m-d');
    $loan = &$loans[$loanIndex];
    $lateDays = circulation_late_days($loan['due_date'], $returnDate);
    $loan['return_date'] = $returnDate;
    $loan['status'] = 'returned';

    foreach ($books as &$book) {
        if ((int)$book['id'] === (int)$loan['book_id']) {
            $book['available_copies'] = min((int)$book['total_copies'], (int)$book['available_copies'] + 1);
            break;
        }
    }
    unset($book);

    $fine = null;
    if ($lateDays > 0) {
        $fineId = 1;
        foreach ($fines as $existing) $fineId = max($fineId, (int)$existing['id'] + 1);
        foreach ($fines as $existing) {
            if ((int)$existing['loan_id'] === (int)$loanId) {
                return ['success' => true, 'loan' => $loan, 'late_days' => $lateDays, 'fine' => $existing];
            }
        }
        $fine = [
            'id' => $fineId,
            'loan_id' => (int)$loanId,
            'user_id' => (int)$loan['user_id'],
            'amount' => round($lateDays * FINE_PER_DAY, 2),
            'status' => 'unpaid',
        ];
        $fines[] = $fine;
    }
    return ['success' => true, 'loan' => $loan, 'late_days' => $lateDays, 'fine' => $fine];
}

function circulation_renew(array &$loans, $loanId, $userId = null)
{
    foreach ($loans as &$loan) {
        if ((int)$loan['id'] !== (int)$loanId) continue;
        if ($userId !== null && (int)$loan['user_id'] !== (int)$userId) return ['success' => false, 'error' => 'Loan not found.'];
        if ($loan['status'] !== 'active' || !empty($loan['return_date'])) return ['success' => false, 'error' => 'Only active, non-overdue loans can be renewed.'];
        $loan['due_date'] = circulation_due_date($loan['due_date']);
        $result = ['success' => true, 'loan' => $loan];
        unset($loan);
        return $result;
    }
    unset($loan);
    return ['success' => false, 'error' => 'Loan not found.'];
}
