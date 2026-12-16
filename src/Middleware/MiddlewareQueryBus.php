<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Query\Query;
use Proton\Query\QueryBus;

final readonly class MiddlewareQueryBus implements QueryBus
{
    /** @var list<QueryMiddleware> */
    private array $middlewares;

    public function __construct(
        private QueryBus $innerBus,
        QueryMiddleware ...$middlewares,
    ) {
        $this->middlewares = array_values($middlewares);
    }

    public function ask(Query $query): mixed
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            static fn (callable $next, QueryMiddleware $middleware): callable =>
                static fn (Query $q): mixed => $middleware->handle($q, $next),
            $this->innerBus->ask(...),
        );

        return $pipeline($query);
    }
}
