<?php

declare(strict_types=1);

namespace App\Document;

use App\Repository\UserRepository;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A registered candidate (or administrator).
 *
 * The security identifier is the immutable document id, not the email:
 * tokens issued before an email change stay valid.
 */
#[ODM\Document(collection: 'users', repositoryClass: UserRepository::class)]
#[ODM\UniqueIndex(keys: ['email' => 'asc'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_USER = 'ROLE_USER';
    public const string ROLE_ADMIN = 'ROLE_ADMIN';

    #[ODM\Id]
    public private(set) ?string $id = null;

    #[ODM\Field]
    public private(set) string $name;

    /** Always stored lowercased, so lookups and the unique index are case-insensitive. */
    #[ODM\Field]
    public private(set) string $email;

    #[ODM\Field]
    private string $password;

    /** @var list<string> Roles granted on top of ROLE_USER. */
    #[ODM\Field(type: 'collection')]
    private array $roles = [];

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $createdAt;

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $updatedAt;

    /**
     * @param string       $hashedPassword never a plain password: hash it with the password hasher first
     * @param list<string> $roles
     */
    public function __construct(string $name, string $email, string $hashedPassword, array $roles = [])
    {
        $this->rename($name);
        $this->changeEmail($email);
        $this->password = $hashedPassword;
        $this->roles = array_values(array_diff($roles, [self::ROLE_USER]));
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
        $this->touch();
    }

    public function changeEmail(string $email): void
    {
        $this->email = self::normalizeEmail($email);
        $this->touch();
    }

    public function changePassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
        $this->touch();
    }

    public function isAdmin(): bool
    {
        return \in_array(self::ROLE_ADMIN, $this->getRoles(), true);
    }

    public function getUserIdentifier(): string
    {
        if (null === $this->id || '' === $this->id) {
            throw new \LogicException('A user must be persisted before being authenticated.');
        }

        return $this->id;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, self::ROLE_USER]));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
