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

        $this->assertSame(20, $pagination->limit);
        $this->assertSame(0, $pagination->offset);
        $this->assertSame('id', $pagination->sortBy);
        $this->assertSame(SortDirection::Ascending, $pagination->direction);
    }

    public function testCalculatesOffsetAndCustomSorting(): void
    {
        $pagination = new Pagination(
            page: 3,
            perPage: 15,
            sortBy: 'created_at',
            direction: SortDirection::Descending,
        );

        $this->assertSame(15, $pagination->limit);
        $this->assertSame(30, $pagination->offset);
        $this->assertSame('created_at', $pagination->sortBy);
        $this->assertSame(SortDirection::Descending, $pagination->direction);
    }

    public function testClampsPageAndPerPageBoundaries(): void
    {
        $tooLow = new Pagination(page: -5, perPage: 0);
        $this->assertSame(1, $tooLow->limit);
        $this->assertSame(0, $tooLow->offset);

        $tooHigh = new Pagination(page: 2, perPage: 500);
        $this->assertSame(100, $tooHigh->limit);
        $this->assertSame(100, $tooHigh->offset);
    }
}
