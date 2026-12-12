<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Document\User;
use App\Repository\UserRepository;
use App\Security\UserProvider;
use App\Tests\Support\Identity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;

#[CoversClass(UserProvider::class)]
final class UserProviderTest extends TestCase
{
    private const string ID = '6750c1f2a8b4e2a1c3d4e5f6';

    private User $user;

    protected function setUp(): void
    {
        $this->user = Identity::assign(new User('Jane', 'jane@example.com', 'hash'), self::ID);
    }

    #[Test]
    public function aLoginLoadsTheUserByEmail(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::once())->method('findOneByEmail')->with('Jane@Example.com')->willReturn($this->user);
        $users->expects(self::never())->method('find');

        self::assertSame($this->user, new UserProvider($users)->loadUserByIdentifier('Jane@Example.com'));
    }

    #[Test]
    public function aTokenLoadsTheUserById(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::once())->method('find')->with(self::ID)->willReturn($this->user);

        self::assertSame($this->user, new UserProvider($users)->loadUserByIdentifier(self::ID));
    }

    #[Test]
    public function aMalformedIdNeverReachesTheDatabase(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::never())->method('find');

        $this->expectException(UserNotFoundException::class);

        new UserProvider($users)->loadUserByIdentifier('{"$ne": null}');
    }

    #[Test]
    public function anUnknownUserIsReported(): void
    {
        $this->expectException(UserNotFoundException::class);

        new UserProvider(self::createStub(UserRepository::class))->loadUserByIdentifier('nobody@example.com');
    }

    #[Test]
    public function refreshingReloadsTheUser(): void
    {
        $users = self::createStub(UserRepository::class);
        $users->method('find')->willReturn($this->user);
        $provider = new UserProvider($users);

        self::assertSame($this->user, $provider->refreshUser($this->user));
        self::assertTrue($provider->supportsClass(User::class));
        self::assertFalse($provider->supportsClass(InMemoryUser::class));

        $this->expectException(UnsupportedUserException::class);
        $provider->refreshUser(new InMemoryUser('jane', 'hash'));
    }
}
