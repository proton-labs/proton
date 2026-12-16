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
     * @param iterable<DomainEvent> $events
     */
    public function replay(iterable $events): void
    {
        foreach ($events as $event) {
            $this->playhead++;
            $this->apply($event);
        }
    }

    /**
     * @param iterable<DomainEvent> $history
     */
    public static function reconstituteFromHistory(iterable $history): static
    {
        $instance = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $instance->replay($history);

        return $instance;
    }

    protected function apply(DomainEvent $event): void
    {
        $reflection = new ReflectionClass($this);
        $methodName = 'apply' . (new ReflectionClass($event))->getShortName();

        if ($reflection->hasMethod($methodName)) {
            $method = $reflection->getMethod($methodName);
            $method->invoke($this, $event);
        }
    }
}
