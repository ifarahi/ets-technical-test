<?php

declare(strict_types=1);

namespace App\Dto\Response;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class TestSessionPageResponse
{
    /** @param list<TestSessionResponse> $items */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: TestSessionResponse::class)))]
        public array $items,
        public PaginationMetadata $pagination,
    ) {
    }
}
