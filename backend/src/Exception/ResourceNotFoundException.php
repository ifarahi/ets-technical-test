<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(404)]
final class ResourceNotFoundException extends DomainException
{
    public function __construct(string $message = 'The requested resource was not found.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'not_found';
    }
}
