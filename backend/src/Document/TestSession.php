<?php

declare(strict_types=1);

namespace App\Document;

use App\Enum\Language;
use App\Repository\TestSessionRepository;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;

/**
 * A language test session candidates can book a seat in.
 *
 * Named "TestSession" rather than "Session" to avoid any confusion with HTTP
 * or database sessions; it is stored in the `sessions` collection.
 *
 * The date and the time of the session are a single UTC instant (`startsAt`),
 * so sessions sort and compare correctly whatever the client's time zone.
 *
 * `availableSeats` is a counter maintained atomically by the booking and
 * cancellation queries (see TestSessionRepository): it is never computed
 * from the reservations, which would not be safe under concurrent bookings.
 */
#[ODM\Document(collection: 'sessions', repositoryClass: TestSessionRepository::class)]
#[ODM\Index(keys: ['startsAt' => 'asc'])]
#[ODM\Index(keys: ['language' => 'asc', 'startsAt' => 'asc'])]
class TestSession
{
    #[ODM\Id]
    public private(set) ?string $id = null;

    #[ODM\Field(type: 'string', enumType: Language::class)]
    public private(set) Language $language;

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $startsAt;

    #[ODM\Field]
    public private(set) string $location;

    /** Total number of seats. */
    #[ODM\Field(type: 'int')]
    public private(set) int $capacity;

    #[ODM\Field(type: 'int')]
    public private(set) int $availableSeats;

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $createdAt;

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $updatedAt;

    public function __construct(Language $language, \DateTimeImmutable $startsAt, string $location, int $capacity)
    {
        if ($capacity < 1) {
            throw new \InvalidArgumentException('A session needs at least one seat.');
        }

        $this->language = $language;
        $this->startsAt = self::toUtc($startsAt);
        $this->location = trim($location);
        $this->capacity = $capacity;
        $this->availableSeats = $capacity;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public static function toUtc(\DateTimeImmutable $dateTime): \DateTimeImmutable
    {
        return $dateTime->setTimezone(new \DateTimeZone('UTC'));
    }

    public function bookedSeats(): int
    {
        return $this->capacity - $this->availableSeats;
    }

    public function isFull(): bool
    {
        return $this->availableSeats <= 0;
    }

    public function hasStarted(\DateTimeImmutable $now): bool
    {
        return $this->startsAt <= $now;
    }
}
