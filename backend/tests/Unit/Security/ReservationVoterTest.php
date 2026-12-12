<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Document\Reservation;
use App\Document\TestSession;
use App\Document\User;
use App\Enum\Language;
use App\Security\Voter\ReservationVoter;
use App\Tests\Support\Identity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

#[CoversClass(ReservationVoter::class)]
final class ReservationVoterTest extends TestCase
{
    private User $owner;
    private Reservation $reservation;

    protected function setUp(): void
    {
        $this->owner = Identity::assign(new User('Jane', 'jane@example.com', 'hash'), 'aaaaaaaaaaaaaaaaaaaaaaaa');
        $session = new TestSession(Language::English, new \DateTimeImmutable('+1 week'), 'Paris', 10);
        $this->reservation = new Reservation($session, $this->owner);
    }

    /** @return iterable<string, array{string}> */
    public static function attributes(): iterable
    {
        yield 'view' => [ReservationVoter::VIEW];
        yield 'cancel' => [ReservationVoter::CANCEL];
    }

    #[Test]
    #[DataProvider('attributes')]
    public function theOwnerIsGranted(string $attribute): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->owner, $attribute));
    }

    #[Test]
    #[DataProvider('attributes')]
    public function anotherUserIsDenied(string $attribute): void
    {
        $other = Identity::assign(new User('John', 'john@example.com', 'hash'), 'bbbbbbbbbbbbbbbbbbbbbbbb');

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($other, $attribute));
    }

    #[Test]
    public function evenAnAdministratorCannotActOnSomeoneElsesReservation(): void
    {
        $admin = Identity::assign(new User('Admin', 'admin@example.com', 'hash', [User::ROLE_ADMIN]), 'cccccccccccccccccccccccc');

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($admin, ReservationVoter::CANCEL));
    }

    #[Test]
    public function anonymousUsersAreDenied(): void
    {
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            new ReservationVoter()->vote(new NullToken(), $this->reservation, [ReservationVoter::VIEW]),
        );
    }

    #[Test]
    public function otherAttributesAndSubjectsAreIgnored(): void
    {
        $token = new UsernamePasswordToken($this->owner, 'api', $this->owner->getRoles());

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, new ReservationVoter()->vote($token, $this->reservation, ['EDIT']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, new ReservationVoter()->vote($token, new \stdClass(), [ReservationVoter::VIEW]));
    }

    private function vote(User $user, string $attribute): int
    {
        return new ReservationVoter()->vote(new UsernamePasswordToken($user, 'api', $user->getRoles()), $this->reservation, [$attribute]);
    }
}
