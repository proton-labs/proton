<?php

declare(strict_types=1);

namespace Proton\Snapshot;

final class InMemorySnapshotStore implements SnapshotStore
{
    /** @var array<string, Snapshot> */
    private array $snapshots = [];

    public function save(Snapshot $snapshot): void
    {
        $this->snapshots[$snapshot->aggregateId] = $snapshot;
    }

    public function load(string $aggregateId): ?Snapshot
    {
        return $this->snapshots[$aggregateId] ?? null;
    }
}
