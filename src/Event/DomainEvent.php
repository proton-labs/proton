<?php

declare(strict_types=1);

namespace Proton\Event;

use DateTimeImmutable;

abstract readonly class DomainEvent
{
    public int $version = 1;
    public DateTimeImmutable $occurredAt;

    public function __construct(
        public string $aggregateId,
        ?DateTimeImmutable $occurredAt = null,
    ) {
        $this->occurredAt = $occurredAt ?? new DateTimeImmutable();
    }
}
