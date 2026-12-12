<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Document\User;

final readonly class UserResponse
{
    /** @param list<string> $roles */
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public array $roles,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self($user->getUserIdentifier(), $user->name, $user->email, $user->getRoles(), $user->createdAt);
    }
}
