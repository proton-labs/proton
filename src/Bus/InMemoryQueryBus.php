<?php

declare(strict_types=1);

namespace Proton\Bus;

use Proton\Query\Query;
use Proton\Query\QueryBus;
use Proton\Query\QueryHandler;
use RuntimeException;

final class InMemoryQueryBus implements QueryBus
{
    /** @var array<class-string<Query>, callable(Query): mixed> */
    private array $handlers = [];

    /**
     * @param class-string<Query> $queryClass
     * @param QueryHandler|callable(Query): mixed $handler
     */
    public function register(string $queryClass, QueryHandler|callable $handler): void
    {
        $this->handlers[$queryClass] = $handler instanceof QueryHandler
            ? $handler->ask(?)
            : $handler;
    }

    public function ask(Query $query): mixed
    {
        $handler = $this->handlers[$query::class]
            ?? throw new RuntimeException(sprintf('No handler registered for query %s', $query::class));

        return $handler($query);
    }
}
