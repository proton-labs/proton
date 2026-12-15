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
        $safePage = max(1, $page);
        $this->limit = clamp($perPage, 1, 100);
        $this->offset = ($safePage - 1) * $this->limit;
    }
}
