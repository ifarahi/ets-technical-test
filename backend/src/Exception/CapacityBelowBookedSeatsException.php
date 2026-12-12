<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class CapacityBelowBookedSeatsException extends DomainException
{
    public function __construct(string $message = 'The capacity cannot be lower than the number of seats already booked.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'capacity_below_booked_seats';
    }
}
