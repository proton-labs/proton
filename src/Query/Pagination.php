<?php

declare(strict_types=1);

namespace Proton\Query;

use SortDirection;

final readonly class Pagination
{
    public int $limit;
    public int $offset;

    public function __construct(
        int $page = 1,
        int $perPage = 20,
        public string $sortBy = 'id',
        public SortDirection $direction = SortDirection::Ascending,
    ) {
        $this->limit = clamp($perPage, 1, 100);
        $maxSafePage = intdiv(PHP_INT_MAX, $this->limit) + 1;
        $safePage = clamp($page, 1, $maxSafePage);
        $this->offset = ($safePage - 1) * $this->limit;
    }
}
