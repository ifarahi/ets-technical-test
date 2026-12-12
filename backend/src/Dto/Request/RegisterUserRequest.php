<?php

declare(strict_types=1);

namespace App\Dto\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/** Payload of POST /api/auth/register. */
final readonly class RegisterUserRequest
{
    public function __construct(
        #[Assert\Sequentially([new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(min: 2, max: 100, normalizer: 'trim')])]
        #[OA\Property(example: 'Jane Doe')]
        public string $name = '',
        #[Assert\Sequentially([new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(max: 180), new Assert\Email(normalizer: 'trim')])]
        #[OA\Property(format: 'email', example: 'jane.doe@example.com')]
        public string $email = '',
        #[Assert\Sequentially([
            new Assert\NotBlank(),
            new Assert\Length(min: 8, max: 128),
            new Assert\PasswordStrength(minScore: Assert\PasswordStrength::STRENGTH_MEDIUM),
        ])]
        #[OA\Property(format: 'password', minLength: 8, example: 'Str0ng#Passw0rd')]
        #[\SensitiveParameter]
        public string $password = '',
    ) {
    }
}
