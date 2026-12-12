<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Enum\Language;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/** Query string of GET /api/sessions. */
final readonly class SessionListQuery
{
    public const int MAX_LIMIT = 50;

    public function __construct(
        #[Assert\Positive]
        #[OA\Property(description: 'Page number, starting at 1.', default: 1)]
        public int $page = 1,
        #[Assert\Range(min: 1, max: self::MAX_LIMIT)]
        #[OA\Property(description: 'Items per page.', default: 10, maximum: self::MAX_LIMIT)]
        public int $limit = 10,
        #[Assert\Choice(callback: [Language::class, 'values'], message: 'Unsupported language. Allowed values: {{ choices }}.')]
        #[OA\Property(description: 'Only sessions in this language (ISO 639-1).', enum: Language::class)]
        public ?string $language = null,
    ) {
    }

    /** Only meaningful once the query has been validated. */
    public function language(): ?Language
    {
        return null !== $this->language ? Language::from($this->language) : null;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->limit;
    }
}
