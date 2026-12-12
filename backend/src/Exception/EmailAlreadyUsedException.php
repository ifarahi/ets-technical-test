<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class EmailAlreadyUsedException extends DomainException
{
    public function __construct(string $message = 'This email address is already used by another account.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'email_already_used';
    }
}
