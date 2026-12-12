<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Document\TestSession;
use App\Enum\Language;
use OpenApi\Attributes as OA;

final readonly class TestSessionResponse
{
    public function __construct(
        public string $id,
        public Language $language,
        #[OA\Property(description: 'Start date and time, UTC (ISO 8601).')]
        public \DateTimeImmutable $startsAt,
        public string $location,
        public int $capacity,
        public int $availableSeats,
        public bool $isFull,
        #[OA\Property(description: 'Whether the authenticated user has booked this session.')]
        public bool $bookedByMe,
    ) {
    }

    public static function fromSession(TestSession $session, bool $bookedByMe): self
    {
        \assert(null !== $session->id);

        return new self(
            $session->id,
            $session->language,
            $session->startsAt,
            $session->location,
            $session->capacity,
            $session->availableSeats,
            $session->isFull(),
            $bookedByMe,
        );
    }
}
