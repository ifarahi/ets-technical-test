<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class SessionAlreadyBookedException extends DomainException
{
    public function __construct(string $message = 'You have already booked this session.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'session_already_booked';
    }
}
