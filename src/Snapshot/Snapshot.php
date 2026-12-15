<?php

declare(strict_types=1);

namespace Proton\Snapshot;

use DateTimeImmutable;
use Proton\Domain\EventSourcedAggregateRoot;

final readonly class Snapshot
{
    public DateTimeImmutable $createdAt;

    public function __construct(
        public string $aggregateId,
        public int $playhead,
        public EventSourcedAggregateRoot $aggregate,
        ?DateTimeImmutable $createdAt = null,
    ) {
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
    }
}
