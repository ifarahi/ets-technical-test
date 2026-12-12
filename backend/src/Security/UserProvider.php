<?php

declare(strict_types=1);

namespace App\Security;

use App\Document\User;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Loads users for both authentication flows:
 *  - login form: the identifier is the email the user typed;
 *  - JWT: the identifier is the user id stored in the token ("sub" claim).
 *
 * Identifying tokens by id keeps them valid when the user changes their email,
 * and reloading the user on every request means a deleted account or a
 * revoked role takes effect immediately.
 *
 * @implements UserProviderInterface<User>
 */
final readonly class UserProvider implements UserProviderInterface
{
    public function __construct(private UserRepository $users)
    {
    }

    public function loadUserByIdentifier(string $identifier): User
    {
        $user = str_contains($identifier, '@')
            ? $this->users->findOneByEmail($identifier)
            : $this->findById($identifier);

        if (null === $user) {
            $exception = new UserNotFoundException();
            $exception->setUserIdentifier($identifier);

            throw $exception;
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): User
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Unsupported user class "%s".', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }

    private function findById(string $id): ?User
    {
        return 1 === preg_match('/^[0-9a-f]{24}$/', $id) ? $this->users->find($id) : null;
    }
}
