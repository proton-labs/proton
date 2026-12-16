<?php

declare(strict_types=1);

namespace Proton\Tests\Repository;

use PHPUnit\Framework\TestCase;
use Proton\Bus\InMemoryEventBus;
use Proton\Domain\EventSourcedAggregateRoot;
use Proton\Event\DomainEvent;
use Proton\EventStore\ConcurrencyException;
use Proton\EventStore\InMemoryEventStore;
use Proton\Repository\AggregateNotFoundException;
use Proton\Repository\EventSourcedRepository;
use Proton\Snapshot\InMemorySnapshotStore;

final class EventSourcedRepositoryTest extends TestCase
{
    public function testSavesPublishesEventsAndReconstitutesAggregate(): void
    {
        $eventStore = new InMemoryEventStore();
        $eventBus = new InMemoryEventBus();
        $published = [];

        $eventBus->subscribe(WalletCreated::class, static function (DomainEvent $e) use (&$published): void {
            $published[] = $e;
        });
        $eventBus->subscribe(MoneyDeposited::class, static function (DomainEvent $e) use (&$published): void {
            $published[] = $e;
        });

        /** @var EventSourcedRepository<TestWallet> $repository */
        $repository = new EventSourcedRepository(TestWallet::class, $eventStore, $eventBus);

        $wallet = TestWallet::open('wallet-1', 100);
        $wallet->deposit(50);

        $repository->save($wallet);

        self::assertCount(2, $published);

        $loaded = $repository->load('wallet-1');
        self::assertSame('wallet-1', $loaded->aggregateId());
        self::assertSame(150, $loaded->balance());
        self::assertSame(1, $loaded->playhead());
    }

    public function testAutomaticallyTakesSnapshotEveryNPassedEventsAndRestoresFromIt(): void
    {
        $eventStore = new InMemoryEventStore();
        $snapshotStore = new InMemorySnapshotStore();

        /** @var EventSourcedRepository<TestWallet> $repository */
        $repository = new EventSourcedRepository(
            aggregateClass: TestWallet::class,
            eventStore: $eventStore,
            snapshotStore: $snapshotStore,
            snapshotInterval: 3,
        );

        // 2 zdarzenia (playhead 0, 1) -> brak snapshotu (próg = 3)
        $wallet = TestWallet::open('wallet-snap', 10);
        $wallet->deposit(10);
        $repository->save($wallet);
        self::assertNull($snapshotStore->load('wallet-snap'));

        // 3. zdarzenie (playhead 2, łącznie 3 zdarzenia) -> zapisuje snapshot
        $wallet->deposit(10);
        $repository->save($wallet);

        /** @var \Proton\Snapshot\Snapshot|null $snapshot */
        $snapshot = $snapshotStore->load('wallet-snap');
        self::assertNotNull($snapshot);
        self::assertSame(2, $snapshot->playhead);

        // 4. zdarzenie (playhead 3) -> odczyt ze snapshotu + tylko 1 zdarzenie delta
        $wallet->deposit(5);
        $repository->save($wallet);

        $restored = $repository->load('wallet-snap');
        self::assertSame(35, $restored->balance());
        self::assertSame(3, $restored->playhead());
    }

    public function testThrowsWhenAggregateNotFound(): void
    {
        /** @var EventSourcedRepository<TestWallet> $repository */
        $repository = new EventSourcedRepository(TestWallet::class, new InMemoryEventStore());

        $this->expectException(AggregateNotFoundException::class);
        $repository->load('non-existent');
    }

    public function testDetectsConcurrentModification(): void
    {
        $eventStore = new InMemoryEventStore();

        /** @var EventSourcedRepository<TestWallet> $repository */
        $repository = new EventSourcedRepository(TestWallet::class, $eventStore);

        $wallet = TestWallet::open('wallet-race', 100);
        $repository->save($wallet);

        // Dwa równoległe procesy ładują ten sam stan (playhead = 0)
        $processA = $repository->load('wallet-race');
        $processB = $repository->load('wallet-race');

        $processA->deposit(20);
        $processB->deposit(50);

        $repository->save($processA);

        $this->expectException(ConcurrencyException::class);
        $repository->save($processB);
    }
}

final readonly class WalletCreated extends DomainEvent
{
    public function __construct(string $aggregateId, public int $initialBalance)
    {
        parent::__construct($aggregateId);
    }
}

final readonly class MoneyDeposited extends DomainEvent
{
    public function __construct(string $aggregateId, public int $amount)
    {
        parent::__construct($aggregateId);
    }
}

final class TestWallet extends EventSourcedAggregateRoot
{
    private string $id;
    private int $balance = 0;

    public static function open(string $id, int $initialBalance): self
    {
        $self = new self();
        $self->recordThat(new WalletCreated($id, $initialBalance));

        return $self;
    }

    public function deposit(int $amount): void
    {
        $this->recordThat(new MoneyDeposited($this->id, $amount));
    }

    public function aggregateId(): string
    {
        return $this->id;
    }

    public function balance(): int
    {
        return $this->balance;
    }

    protected function applyWalletCreated(WalletCreated $event): void
    {
        $this->id = $event->aggregateId;
        $this->balance = $event->initialBalance;
    }

    protected function applyMoneyDeposited(MoneyDeposited $event): void
    {
        $this->balance += $event->amount;
    }
}
