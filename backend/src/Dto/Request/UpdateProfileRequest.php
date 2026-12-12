<?php

declare(strict_types=1);

namespace App\Dto\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/** Payload of PATCH /api/me: only the fields sent are updated. */
final readonly class UpdateProfileRequest
{
    public function __construct(
        #[Assert\Sequentially([new Assert\NotBlank(allowNull: true, normalizer: 'trim'), new Assert\Length(min: 2, max: 100, normalizer: 'trim')])]
        #[OA\Property(example: 'Jane Smith')]
        public ?string $name = null,
        #[Assert\Sequentially([new Assert\NotBlank(allowNull: true, normalizer: 'trim'), new Assert\Length(max: 180), new Assert\Email(normalizer: 'trim')])]
        #[OA\Property(format: 'email', example: 'jane.smith@example.com')]
        public ?string $email = null,
    ) {
    }
}
