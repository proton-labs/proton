<?php

declare(strict_types=1);

namespace Proton\Repository;

use InvalidArgumentException;
use Proton\Domain\EventSourcedAggregateRoot;
use Proton\Event\EventBus;
use Proton\EventStore\EventStore;
use Proton\Snapshot\Snapshot;
use Proton\Snapshot\SnapshotStore;

/**
 * @template T of EventSourcedAggregateRoot
 */
final readonly class EventSourcedRepository
{
    /**
     * @param class-string<T> $aggregateClass
     */
    public function __construct(
        private string $aggregateClass,
        private EventStore $eventStore,
        private ?EventBus $eventBus = null,
        private ?SnapshotStore $snapshotStore = null,
        private int $snapshotInterval = 50,
    ) {
        if ($this->snapshotInterval < 1) {
            throw new InvalidArgumentException('Snapshot interval must be at least 1.');
        }
    }

    /**
     * @param T $aggregate
     */
    public function save(EventSourcedAggregateRoot $aggregate): void
    {
        if (!$aggregate instanceof $this->aggregateClass) {
            throw new InvalidArgumentException(sprintf(
                'Expected aggregate of type %s, got %s.',
                $this->aggregateClass,
                $aggregate::class,
            ));
        }

        $events = $aggregate->pullEvents();

        if ($events === []) {
            return;
        }

        $aggregateId = $aggregate->aggregateId();
        $currentPlayhead = $aggregate->playhead();
        $expectedPlayhead = $currentPlayhead - count($events);

        $this->eventStore->append($aggregateId, $events, $expectedPlayhead);

        if ($this->snapshotStore !== null && $this->shouldTakeSnapshot($expectedPlayhead, $currentPlayhead)) {
            $this->snapshotStore->save(new Snapshot($aggregateId, $currentPlayhead, $aggregate));
        }

        $this->eventBus?->publish(...$events);
    }

    /**
     * @return T
     * @throws AggregateNotFoundException
     */
    public function load(string $aggregateId): EventSourcedAggregateRoot
    {
        $snapshot = $this->snapshotStore?->load($aggregateId);

        if ($snapshot !== null && $snapshot->aggregate instanceof $this->aggregateClass) {
            $aggregate = $snapshot->aggregate;
            $deltaEvents = $this->eventStore->load($aggregateId, fromPlayhead: $snapshot->playhead + 1);

            if ($deltaEvents !== []) {
                $aggregate->replay($deltaEvents);
            }

            return $aggregate;
        }

        $events = $this->eventStore->load($aggregateId);

        if ($events === []) {
            throw AggregateNotFoundException::withId($this->aggregateClass, $aggregateId);
        }

        return ($this->aggregateClass)::reconstituteFromHistory($events);
    }

    private function shouldTakeSnapshot(int $previousPlayhead, int $currentPlayhead): bool
    {
        $previousBucket = intdiv(max(0, $previousPlayhead + 1), $this->snapshotInterval);
        $currentBucket = intdiv($currentPlayhead + 1, $this->snapshotInterval);

        return $currentBucket > $previousBucket;
    }
}
