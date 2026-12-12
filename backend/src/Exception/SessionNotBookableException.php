<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class SessionNotBookableException extends DomainException
{
    public function __construct(string $message = 'This session has already started and can no longer be booked.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'session_not_bookable';
    }
}
