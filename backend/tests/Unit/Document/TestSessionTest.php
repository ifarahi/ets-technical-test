<?php

declare(strict_types=1);

namespace App\Tests\Unit\Document;

use App\Document\TestSession;
use App\Enum\Language;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(TestSession::class)]
final class TestSessionTest extends TestCase
{
    #[Test]
    public function aNewSessionHasAllItsSeatsAvailable(): void
    {
        $session = new TestSession(Language::French, new \DateTimeImmutable('+1 week'), ' Lyon ', 15);

        self::assertSame(15, $session->availableSeats);
        self::assertSame(0, $session->bookedSeats());
        self::assertFalse($session->isFull());
        self::assertSame('Lyon', $session->location);
    }

    #[Test]
    public function theStartIsStoredInUtc(): void
    {
        $session = new TestSession(Language::French, new \DateTimeImmutable('2099-06-01 09:00', new \DateTimeZone('Europe/Paris')), 'Lyon', 15);

        self::assertSame('2099-06-01T07:00:00+00:00', $session->startsAt->format(\DATE_ATOM));
    }

    #[Test]
    public function aSessionNeedsAtLeastOneSeat(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TestSession(Language::French, new \DateTimeImmutable('+1 week'), 'Lyon', 0);
    }

    #[Test]
    public function aSessionHasStartedFromItsStartTime(): void
    {
        $startsAt = new \DateTimeImmutable('2099-06-01T09:00:00Z');
        $session = new TestSession(Language::French, $startsAt, 'Lyon', 15);

        self::assertFalse($session->hasStarted($startsAt->modify('-1 second')));
        self::assertTrue($session->hasStarted($startsAt));
        self::assertTrue($session->hasStarted($startsAt->modify('+1 hour')));
    }
}
