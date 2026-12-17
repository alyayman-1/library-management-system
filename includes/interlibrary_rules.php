<?php
function interlibrary_transition_allowed($from, $to)
{
    return ($from === 'pending' && in_array($to, ['approved', 'rejected'], true))
        || ($from === 'approved' && $to === 'received');
}

function valid_interlibrary_request($user_id, $title, $partner, array $users)
{
    $member = find_by_id($users, $user_id);
    return $member && $member['role'] === 'member'
        && trim((string)$title) !== '' && input_character_count(trim((string)$title)) <= 160
        && trim((string)$partner) !== '' && input_character_count(trim((string)$partner)) <= 120;
}
