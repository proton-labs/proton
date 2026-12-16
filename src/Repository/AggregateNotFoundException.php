<?php

declare(strict_types=1);

namespace Proton\Repository;

use RuntimeException;

final class AggregateNotFoundException extends RuntimeException
{
    public static function withId(string $aggregateClass, string $aggregateId): self
    {
        return new self(sprintf('Aggregate %s with ID "%s" was not found.', $aggregateClass, $aggregateId));
    }
}
