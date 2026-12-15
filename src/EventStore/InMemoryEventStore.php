<?php

declare(strict_types=1);

namespace Proton\EventStore;

use Proton\Event\DomainEvent;

final class InMemoryEventStore implements EventStore
{
    /** @var array<string, list<DomainEvent>> */
    private array $streams = [];

    public function append(string $aggregateId, array $events, ?int $expectedPlayhead = null): void
    {
        if ($events === []) {
            return;
        }

        $currentStream = $this->streams[$aggregateId] ?? [];
        $actualPlayhead = count($currentStream) - 1;

        if ($expectedPlayhead !== null && $actualPlayhead !== $expectedPlayhead) {
            throw ConcurrencyException::versionMismatch($aggregateId, $expectedPlayhead, $actualPlayhead);
        }

        $this->streams[$aggregateId] = [...$currentStream, ...$events];
    }

    public function load(string $aggregateId, int $fromPlayhead = 0): array
    {
        $stream = $this->streams[$aggregateId] ?? [];

        if ($fromPlayhead <= 0) {
            return $stream;
        }

        return array_slice($stream, $fromPlayhead);
    }
}
