<?php

declare(strict_types=1);

namespace Proton\Tests\Query;

use PHPUnit\Framework\TestCase;
use Proton\Query\Pagination;
use SortDirection;

final class PaginationTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $pagination = new Pagination();

        self::assertSame(20, $pagination->limit);
        self::assertSame(0, $pagination->offset);
        self::assertSame('id', $pagination->sortBy);
        self::assertSame(SortDirection::Ascending, $pagination->direction);
    }

    public function testCalculatesOffsetAndCustomSorting(): void
    {
        $pagination = new Pagination(
            page: 3,
            perPage: 15,
            sortBy: 'created_at',
            direction: SortDirection::Descending,
        );

        self::assertSame(15, $pagination->limit);
        self::assertSame(30, $pagination->offset);
        self::assertSame('created_at', $pagination->sortBy);
        self::assertSame(SortDirection::Descending, $pagination->direction);
    }

    public function testClampsPageAndPerPageBoundaries(): void
    {
        $tooLow = new Pagination(page: -5, perPage: 0);
        self::assertSame(1, $tooLow->limit);
        self::assertSame(0, $tooLow->offset);

        $tooHigh = new Pagination(page: 2, perPage: 500);
        self::assertSame(100, $tooHigh->limit);
        self::assertSame(100, $tooHigh->offset);
    }

    public function testPreventsIntegerOverflowWhenPageIsPhpIntMax(): void
    {
        $pagination = new Pagination(page: PHP_INT_MAX, perPage: 20);

        self::assertSame(20, $pagination->limit);
        self::assertLessThanOrEqual(PHP_INT_MAX, $pagination->offset);
        self::assertGreaterThan(0, $pagination->offset);
    }
}
