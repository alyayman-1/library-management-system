<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/reservation_rules.php';

final class ReservationRulesTest extends TestCase
{
    private array $book = ['id'=>7, 'available_copies'=>0];

    public function testUnavailableBookCanBeReservedWhenNoActiveReservationExists(): void
    {
        self::assertTrue(reservation_book_is_eligible($this->book, [], 12));
    }

    public function testAvailableBookCannotBeReserved(): void
    {
        self::assertFalse(reservation_book_is_eligible(['id'=>7,'available_copies'=>1], [], 12));
    }

    public function testMemberCannotMakeDuplicateActiveReservation(): void
    {
        $reservations = [['id'=>1,'book_id'=>7,'user_id'=>12,'status'=>'waiting']];
        self::assertFalse(reservation_book_is_eligible($this->book, $reservations, 12));
    }

    public function testCancelledReservationDoesNotBlockNewReservation(): void
    {
        $reservations = [['id'=>1,'book_id'=>7,'user_id'=>12,'status'=>'cancelled']];
        self::assertTrue(reservation_book_is_eligible($this->book, $reservations, 12));
    }

    public function testReadyRequiresLibrarianAndWaitingStatus(): void
    {
        self::assertTrue(reservation_transition_allowed('waiting', 'ready', 'librarian'));
        self::assertFalse(reservation_transition_allowed('waiting', 'ready', 'member'));
        self::assertFalse(reservation_transition_allowed('cancelled', 'ready', 'librarian'));
    }

    public function testMemberCanOnlyCancelActiveReservationStates(): void
    {
        self::assertTrue(reservation_transition_allowed('waiting', 'cancelled', 'member'));
        self::assertTrue(reservation_transition_allowed('ready', 'cancelled', 'member'));
        self::assertFalse(reservation_transition_allowed('cancelled', 'cancelled', 'member'));
    }
}
