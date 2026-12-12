<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class SessionFullException extends DomainException
{
    public function __construct(string $message = 'This session is full.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'session_full';
    }
}
