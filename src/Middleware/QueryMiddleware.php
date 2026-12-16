<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Query\Query;

interface QueryMiddleware
{
    /**
     * @param callable(Query): mixed $next
     */
    public function ask(Query $query, callable $next): mixed;
}
