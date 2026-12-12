<?php

declare(strict_types=1);

namespace App\Dto\Response;

use OpenApi\Attributes as OA;

/** Returned on login and registration. */
final readonly class AuthResponse
{
    public function __construct(
        #[OA\Property(description: 'JWT to send as "Authorization: Bearer <token>".')]
        public string $token,
        public UserResponse $user,
    ) {
    }
}
