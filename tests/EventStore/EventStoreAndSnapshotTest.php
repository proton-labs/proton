<?php

declare(strict_types=1);

namespace Proton\Tests\EventStore;

use PHPUnit\Framework\TestCase;
use Proton\Domain\EventSourcedAggregateRoot;
use Proton\Event\DomainEvent;
use Proton\EventStore\ConcurrencyException;
use Proton\EventStore\InMemoryEventStore;
use Proton\Snapshot\InMemorySnapshotStore;
use Proton\Snapshot\Snapshot;

final class EventStoreAndSnapshotTest extends TestCase
{
    public function testAppendsAndLoadsEventsFromSpecificPlayhead(): void
    {
        $store = new InMemoryEventStore();
        $e0 = new TestNumberAdded('acc-1', 10);
        $e1 = new TestNumberAdded('acc-1', 20);
        $e2 = new TestNumberAdded('acc-1', 30);

        $store->append('acc-1', [$e0, $e1], expectedPlayhead: -1);
        $store->append('acc-1', [$e2], expectedPlayhead: 1);

        $this->assertSame([$e0, $e1, $e2], $store->load('acc-1'));
        $this->assertSame([$e2], $store->load('acc-1', fromPlayhead: 2));
        $this->assertSame([], $store->load('unknown-id'));
    }

    public function testThrowsConcurrencyExceptionOnPlayheadMismatch(): void
    {
        $store = new InMemoryEventStore();
        $store->append('acc-1', [new TestNumberAdded('acc-1', 10)], expectedPlayhead: -1);

        $this->expectException(ConcurrencyException::class);
        $store->append('acc-1', [new TestNumberAdded('acc-1', 99)], expectedPlayhead: -1);
    }

    public function testSavesAndRestoresAggregateFromSnapshotAndDeltaEvents(): void
    {
        $eventStore = new InMemoryEventStore();
        $snapshotStore = new InMemorySnapshotStore();

        $aggregate = TestLedger::create('ledger-1', 100);
        $aggregate->add(50);

        $events = $aggregate->pullEvents();
        $eventStore->append('ledger-1', $events, expectedPlayhead: -1);

        // Zapisujemy snapshot na playhead = 1 (stan = 150)
        $snapshotStore->save(new Snapshot('ledger-1', $aggregate->playhead(), $aggregate));

        // Kolejne zdarzenie po snapshocie (playhead = 2, stan = 175)
        $aggregate->add(25);
        $eventStore->append('ledger-1', $aggregate->pullEvents(), expectedPlayhead: 1);

        // Odtworzenie ze snapshotu + tylko nowych zdarzeń
        $loadedSnapshot = $snapshotStore->load('ledger-1');
        $this->assertNotNull($loadedSnapshot);

        /** @var TestLedger $restored */
        $restored = $loadedSnapshot->aggregate;
        $deltaEvents = $eventStore->load('ledger-1', fromPlayhead: $loadedSnapshot->playhead + 1);
        $restored->applyDelta($deltaEvents);

        $this->assertSame(175, $restored->balance());
        $this->assertSame(2, $restored->playhead());
    }
}

final readonly class TestNumberAdded extends DomainEvent
{
    public function __construct(string $aggregateId, public int $amount)
    {
        parent::__construct($aggregateId);
    }
}

final class TestLedger extends EventSourcedAggregateRoot
{
    private string $id;
    private int $balance = 0;

    public static function create(string $id, int $initial): self
    {
        $self = new self();
        $self->recordThat(new TestNumberAdded($id, $initial));

        return $self;
    }

    public function add(int $amount): void
    {
        $this->recordThat(new TestNumberAdded($this->id, $amount));
    }

    /**
     * @param iterable<DomainEvent> $events
     */
    public function applyDelta(iterable $events): void
    {
        foreach ($events as $event) {
            $this->apply($event);
        }
    }

    public function aggregateId(): string
    {
        return $this->id;
    }

    public function balance(): int
    {
        return $this->balance;
    }

    protected function applyTestNumberAdded(TestNumberAdded $event): void
    {
        $this->id ??= $event->aggregateId;
        $this->balance += $event->amount;
    }
}
