<?php
/** Pure reservation rules shared by the UI and unit tests. */
function reservation_book_is_eligible($book, array $reservations, $user_id)
{
    if (!$book || (int)($book['available_copies'] ?? 0) > 0) return false;
    foreach ($reservations as $reservation) {
        if ((int)$reservation['book_id'] === (int)$book['id']
            && (int)$reservation['user_id'] === (int)$user_id
            && in_array($reservation['status'], ['waiting', 'ready'], true)) return false;
    }
    return true;
}

function reservation_transition_allowed($from, $to, $actor_role)
{
    if ($to === 'cancelled') return in_array($actor_role, ['member', 'librarian'], true) && in_array($from, ['waiting', 'ready'], true);
    if ($to === 'ready') return $actor_role === 'librarian' && $from === 'waiting';
    return false;
}
