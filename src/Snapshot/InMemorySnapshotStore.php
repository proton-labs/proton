<?php

declare(strict_types=1);

namespace Proton\Snapshot;

final class InMemorySnapshotStore implements SnapshotStore
{
    /** @var array<string, Snapshot> */
    private array $snapshots = [];

    public function save(Snapshot $snapshot): void
    {
        $this->snapshots[$snapshot->aggregateId] = new Snapshot(
            $snapshot->aggregateId,
            $snapshot->playhead,
            clone $snapshot->aggregate,
            $snapshot->createdAt,
        );
    }

    public function load(string $aggregateId): ?Snapshot
    {
        $snapshot = $this->snapshots[$aggregateId] ?? null;

        if ($snapshot === null) {
            return null;
        }

        return new Snapshot(
            $snapshot->aggregateId,
            $snapshot->playhead,
            clone $snapshot->aggregate,
            $snapshot->createdAt,
        );
    }
}
