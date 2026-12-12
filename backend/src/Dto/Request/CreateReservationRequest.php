<?php

declare(strict_types=1);

namespace App\Dto\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/** Payload of POST /api/reservations. */
final readonly class CreateReservationRequest
{
    public function __construct(
        #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Regex(pattern: '/^[0-9a-f]{24}$/', message: 'This is not a valid session id.')])]
        #[OA\Property(example: '6750c1f2a8b4e2a1c3d4e5f6')]
        public string $sessionId = '',
    ) {
    }
}
