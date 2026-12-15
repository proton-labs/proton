<?php

declare(strict_types=1);

namespace Proton\Domain;

use Proton\Event\DomainEvent;
use ReflectionClass;

abstract class EventSourcedAggregateRoot extends AggregateRoot
{
    private int $playhead = -1;

    public function playhead(): int
    {
        return $this->playhead;
    }

    protected function recordThat(DomainEvent $event): void
    {
        $this->playhead++;
        $this->apply($event);
        $this->record($event);
    }

    /**
     * @param iterable<DomainEvent> $history
     */
    public static function reconstituteFromHistory(iterable $history): static
    {
        $instance = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();

        foreach ($history as $event) {
            $instance->playhead++;
            $instance->apply($event);
        }

        return $instance;
    }

    protected function apply(DomainEvent $event): void
    {
        $shortName = (new ReflectionClass($event))->getShortName();
        $method = 'apply' . $shortName;

        if (method_exists($this, $method)) {
            $this->$method($event);
        }
    }
}
