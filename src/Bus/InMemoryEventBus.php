<?php

declare(strict_types=1);

namespace Proton\Bus;

use Proton\Event\DomainEvent;
use Proton\Event\EventBus;
use Proton\Event\EventListener;

final class InMemoryEventBus implements EventBus
{
    /** @var array<class-string<DomainEvent>, list<callable(DomainEvent): void>> */
    private array $listeners = [];

    /**
     * @param class-string<DomainEvent> $eventClass
     * @param EventListener|callable(DomainEvent): void $listener
     */
    public function subscribe(string $eventClass, EventListener|callable $listener): void
    {
        $this->listeners[$eventClass][] = $listener instanceof EventListener
            ? $listener->handle(?)
            : $listener;
    }

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            foreach ($this->listeners[$event::class] ?? [] as $listener) {
                $listener($event);
            }
        }
    }
}
