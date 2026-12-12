<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class ReservationNotCancellableException extends DomainException
{
    public function __construct(string $message = 'This session has already started: the reservation can no longer be cancelled.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'reservation_not_cancellable';
    }
}
