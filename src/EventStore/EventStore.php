<?php

declare(strict_types=1);

namespace Proton\EventStore;

use Proton\Event\DomainEvent;

interface EventStore
{
    /**
     * @param list<DomainEvent> $events
     * @throws ConcurrencyException
     */
    public function append(string $aggregateId, array $events, ?int $expectedPlayhead = null): void;

    /**
     * @return list<DomainEvent>
     */
    public function load(string $aggregateId, int $fromPlayhead = 0): array;
}
