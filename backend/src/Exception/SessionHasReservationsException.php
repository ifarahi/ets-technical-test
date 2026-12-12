<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class SessionHasReservationsException extends DomainException
{
    public function __construct(string $message = 'This session has reservations and cannot be deleted. Cancel them first.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'session_has_reservations';
    }
}
