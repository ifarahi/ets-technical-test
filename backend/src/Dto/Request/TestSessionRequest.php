<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Enum\Language;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/** Payload to create (POST) or replace (PUT) a test session. */
final readonly class TestSessionRequest
{
    public const int MAX_CAPACITY = 500;

    public function __construct(
        #[Assert\Sequentially([
            new Assert\NotBlank(),
            new Assert\Choice(callback: [Language::class, 'values'], message: 'Unsupported language. Allowed values: {{ choices }}.'),
        ])]
        #[OA\Property(description: 'ISO 639-1 language code.', enum: Language::class, example: 'en')]
        public string $language = '',
        #[Assert\Sequentially([new Assert\NotNull(), new Assert\GreaterThan('now', message: 'The session must start in the future.')])]
        #[OA\Property(description: 'Start date and time (ISO 8601, stored in UTC).', example: '2027-03-15T09:00:00+01:00')]
        public ?\DateTimeImmutable $startsAt = null,
        #[Assert\Sequentially([new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(min: 2, max: 150, normalizer: 'trim')])]
        #[OA\Property(example: 'ETS Test Center - Paris La Défense')]
        public string $location = '',
        #[Assert\Sequentially([new Assert\NotNull(), new Assert\Range(min: 1, max: self::MAX_CAPACITY)])]
        #[OA\Property(description: 'Total number of seats.', example: 20)]
        public ?int $capacity = null,
    ) {
    }

    /** Only meaningful once the request has been validated. */
    public function language(): Language
    {
        return Language::from($this->language);
    }
}
