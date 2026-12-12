<?php

declare(strict_types=1);

namespace App\Tests\Unit\Document;

use App\Document\User;
use App\Tests\Support\Identity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(User::class)]
final class UserTest extends TestCase
{
    #[Test]
    public function theEmailIsNormalized(): void
    {
        $user = new User('Jane', '  Jane.DOE@Example.COM ', 'hash');

        self::assertSame('jane.doe@example.com', $user->email);

        $user->changeEmail('NEW@example.com');
        self::assertSame('new@example.com', $user->email);
    }

    #[Test]
    public function everyUserHasTheUserRole(): void
    {
        self::assertSame([User::ROLE_USER], new User('Jane', 'jane@example.com', 'hash')->getRoles());

        $admin = new User('Admin', 'admin@example.com', 'hash', [User::ROLE_ADMIN, User::ROLE_USER]);
        self::assertSame([User::ROLE_ADMIN, User::ROLE_USER], $admin->getRoles());
        self::assertTrue($admin->isAdmin());
    }

    #[Test]
    public function theSecurityIdentifierIsTheImmutableId(): void
    {
        $user = Identity::assign(new User('Jane', 'jane@example.com', 'hash'), '6750c1f2a8b4e2a1c3d4e5f6');

        self::assertSame('6750c1f2a8b4e2a1c3d4e5f6', $user->getUserIdentifier());
    }

    #[Test]
    public function anUnsavedUserCannotBeAuthenticated(): void
    {
        $this->expectException(\LogicException::class);

        new User('Jane', 'jane@example.com', 'hash')->getUserIdentifier();
    }
}
