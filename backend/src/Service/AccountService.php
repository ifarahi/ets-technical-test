<?php

declare(strict_types=1);

namespace App\Service;

use App\Document\User;
use App\Dto\Request\RegisterUserRequest;
use App\Dto\Request\UpdateProfileRequest;
use App\Exception\EmailAlreadyUsedException;
use App\Mongo\MongoErrors;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Registration and profile management.
 *
 * Email uniqueness is checked upfront to return a clear error, and enforced
 * by a unique index for the race where two requests register the same email.
 */
final readonly class AccountService
{
    public function __construct(
        private UserRepository $users,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function register(RegisterUserRequest $request): User
    {
        if ($this->users->isEmailTaken($request->email)) {
            throw new EmailAlreadyUsedException();
        }

        $user = new User($request->name, $request->email, hashedPassword: '');
        $user->changePassword($this->passwordHasher->hashPassword($user, $request->password));

        $this->save($user);

        return $user;
    }

    public function updateProfile(User $user, UpdateProfileRequest $request): User
    {
        if (null !== $request->name) {
            $user->rename($request->name);
        }

        if (null !== $request->email && User::normalizeEmail($request->email) !== $user->email) {
            if ($this->users->isEmailTaken($request->email, except: $user)) {
                throw new EmailAlreadyUsedException();
            }

            $user->changeEmail($request->email);
        }

        $this->save($user);

        return $user;
    }

    private function save(User $user): void
    {
        try {
            $this->users->save($user);
        } catch (\Throwable $exception) {
            if (MongoErrors::isDuplicateKey($exception)) {
                throw new EmailAlreadyUsedException();
            }

            throw $exception;
        }
    }
}
