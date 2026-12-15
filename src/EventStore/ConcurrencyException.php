<?php

declare(strict_types=1);

namespace Proton\EventStore;

use RuntimeException;

final class ConcurrencyException extends RuntimeException
{
    public static function versionMismatch(string $aggregateId, int $expectedVersion, int $actualVersion): self
    {
        return new self(sprintf(
            'Concurrency conflict for aggregate "%s": expected playhead %d, but actual is %d.',
            $aggregateId,
            $expectedVersion,
            $actualVersion,
        ));
    }
}
