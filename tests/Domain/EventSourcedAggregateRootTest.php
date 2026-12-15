<?php

declare(strict_types=1);

namespace Proton\Tests\Domain;

use PHPUnit\Framework\TestCase;
use Proton\Domain\EventSourcedAggregateRoot;
use Proton\Event\DomainEvent;

final class EventSourcedAggregateRootTest extends TestCase
{
    public function testRecordThatAppliesEventAndIncrementsPlayhead(): void
    {
        $aggregate = TestCounterAggregate::create('counter-1', 10);
        $aggregate->increment(5);

        $this->assertSame('counter-1', $aggregate->aggregateId());
        $this->assertSame(15, $aggregate->value());
        $this->assertSame(1, $aggregate->playhead());

        $events = $aggregate->pullEvents();
        $this->assertCount(2, $events);
        $this->assertInstanceOf(CounterCreated::class, $events[0]);
        $this->assertInstanceOf(CounterIncremented::class, $events[1]);
    }

    public function testReconstituteFromHistoryRebuildsStateWithoutRecordingNewEvents(): void
    {
        $history = [
            new CounterCreated('counter-99', 100),
            new CounterIncremented('counter-99', 25),
            new CounterIncremented('counter-99', 5),
        ];

        $aggregate = TestCounterAggregate::reconstituteFromHistory($history);

        $this->assertSame('counter-99', $aggregate->aggregateId());
        $this->assertSame(130, $aggregate->value());
        $this->assertSame(2, $aggregate->playhead());
        $this->assertSame([], $aggregate->pullEvents());
    }
}

final readonly class CounterCreated extends DomainEvent
{
    public function __construct(string $aggregateId, public int $initialValue)
    {
        parent::__construct($aggregateId);
    }
}

final readonly class CounterIncremented extends DomainEvent
{
    public function __construct(string $aggregateId, public int $amount)
    {
        parent::__construct($aggregateId);
    }
}

final class TestCounterAggregate extends EventSourcedAggregateRoot
{
    private string $id;
    private int $value = 0;

    public static function create(string $id, int $initialValue): self
    {
        $self = new self();
        $self->recordThat(new CounterCreated($id, $initialValue));

        return $self;
    }

    public function increment(int $amount): void
    {
        $this->recordThat(new CounterIncremented($this->id, $amount));
    }

    public function aggregateId(): string
    {
        return $this->id;
    }

    public function value(): int
    {
        return $this->value;
    }

    protected function applyCounterCreated(CounterCreated $event): void
    {
        $this->id = $event->aggregateId;
        $this->value = $event->initialValue;
    }

    protected function applyCounterIncremented(CounterIncremented $event): void
    {
        $this->value += $event->amount;
    }
}
