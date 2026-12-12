<?php

declare(strict_types=1);

namespace App\Tests\Unit\Dto;

use App\Dto\Response\PaginationMetadata;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(PaginationMetadata::class)]
final class PaginationMetadataTest extends TestCase
{
    #[Test]
    #[TestWith([0, 10, 0])]
    #[TestWith([1, 10, 1])]
    #[TestWith([10, 10, 1])]
    #[TestWith([11, 10, 2])]
    #[TestWith([49, 5, 10])]
    public function theNumberOfPagesIsRoundedUp(int $totalItems, int $limit, int $expectedPages): void
    {
        self::assertSame($expectedPages, new PaginationMetadata(1, $limit, $totalItems)->totalPages);
    }
}
