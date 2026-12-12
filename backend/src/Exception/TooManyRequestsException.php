<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(429)]
final class TooManyRequestsException extends DomainException
{
    public function __construct(
        public readonly ?\DateTimeImmutable $retryAfter = null,
        string $message = 'Too many attempts. Please try again later.',
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'too_many_requests';
    }
}
