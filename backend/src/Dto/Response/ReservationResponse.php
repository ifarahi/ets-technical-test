<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Document\Reservation;

final readonly class ReservationResponse
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $reservedAt,
        public TestSessionResponse $session,
    ) {
    }

    public static function fromReservation(Reservation $reservation): self
    {
        \assert(null !== $reservation->id);

        return new self(
            $reservation->id,
            $reservation->reservedAt,
            TestSessionResponse::fromSession($reservation->session, bookedByMe: true),
        );
    }
}
