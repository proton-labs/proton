# Proton

A lightweight, strictly typed **CQRS & Event Sourcing** library built specifically for **PHP 8.6+**.

## Features

- **Zero runtime dependencies** — pure PHP 8.6+ primitives (`\SortDirection`, `clamp()`, `Time\Duration`, Partial Function Application `(?)`, and `readonly` property defaults)
- **CQRS Buses** — `InMemoryCommandBus`, `InMemoryQueryBus`, and `InMemoryEventBus`
- **Attribute-driven discovery** — `#[AsCommandHandler]`, `#[AsQueryHandler]`, and `#[AsEventListener]` with automatic type inference
- **Event Sourcing & Snapshots** — `EventSourcedAggregateRoot`, `EventStore`, `SnapshotStore`, and generic `EventSourcedRepository<T>` with optimistic concurrency control
- **Pipeline Middleware** — composable `MiddlewareCommandBus` and `MiddlewareQueryBus` with built-in `TimingMiddleware` (`Time\Duration`) and `LoggingMiddleware`
- **Quality assured** — tested with PHPUnit 12 and analyzed with PHPStan at level `max` (`strict-rules`)

---

## Requirements

- PHP **8.6** or higher

## Installation

```bash
composer require proton-labs/proton
```

---

## Quick Start

### 1. Commands, Queries & Events

```php
<?php

declare(strict_types=1);

use Proton\Command\Command;
use Proton\Event\DomainEvent;
use Proton\Query\Pagination;
use Proton\Query\Query;
use SortDirection;

// Command
final readonly class OpenAccount implements Command
{
    public function __construct(
        public string \$accountId,
        public int \$initialBalance,
    ) {}
}

// Query using native PHP 8.6 \SortDirection & clamp()
final readonly class ListAccounts implements Query
{
    public Pagination \$pagination;

    public function __construct(int \$page = 1, int \(perPage = 20) {\)this->pagination = new Pagination(page, perPage, 'created_at', SortDirection::Descending);
    }
}

// Domain Event (inherits version = 1 and occurredAt from DomainEvent)
final readonly class AccountOpened extends DomainEvent
{
    public function __construct(
        string \$accountId,
        public int \$initialBalance,
    ) {
        parent::__construct(\$accountId);
    }
}
```

---

### 2. Event-Sourced Aggregate Root

```php
<?php

declare(strict_types=1);

use Proton\Domain\EventSourcedAggregateRoot;

final class BankAccount extends EventSourcedAggregateRoot
{
    private string \$id;
    private int \$balance = 0;

    public static function open(string id, int initialBalance): self
    {
        \(account = new self();\)account->recordThat(new AccountOpened(id, initialBalance));

        return \$account;
    }

    public function aggregateId(): string
    {
        return \$this->id;
    }

    public function balance(): int
    {
        return \$this->balance;
    }

    protected function applyAccountOpened(AccountOpened \$event): void
    {
        this->id = event->aggregateId;
        this->balance = event->initialBalance;
    }
}
```

---

### 3. Event Store, Snapshots & Generic Repository

`EventSourcedRepository<T>` automatically persists events with optimistic concurrency checks, creates snapshots every *N* events, and publishes domain events to the `EventBus`.

```php
<?php

declare(strict_types=1);

use Proton\Bus\InMemoryEventBus;
use Proton\EventStore\InMemoryEventStore;
use Proton\Repository\EventSourcedRepository;
use Proton\Snapshot\InMemorySnapshotStore;

\$eventStore = new InMemoryEventStore();
\(snapshotStore = new InMemorySnapshotStore();\)eventBus = new InMemoryEventBus();

/** @var EventSourcedRepository<BankAccount> \(repository */\)repository = new EventSourcedRepository(
    aggregateClass: BankAccount::class,
    eventStore: \$eventStore,
    eventBus: \$eventBus,
    snapshotStore: \$snapshotStore,
    snapshotInterval: 50,
);

\$account = BankAccount::open('acc-100', 500);
repository->save(account);

restored = repository->load('acc-100');
```

---

### 4. Attribute-Based Handler Registration

Mark handlers or multi-method projectors with attributes and register them automatically via `AttributeBusRegistrar`:

```php
<?php

declare(strict_types=1);

use Proton\Attribute\AsCommandHandler;
use Proton\Attribute\AsEventListener;
use Proton\Bus\AttributeBusRegistrar;
use Proton\Bus\InMemoryCommandBus;
use Proton\Bus\InMemoryEventBus;

#[AsCommandHandler]
final readonly class OpenAccountHandler
{
    public function __construct(private EventSourcedRepository \$repository) {}

    public function __invoke(OpenAccount \$command): void
    {
        \$account = BankAccount::open(command->accountId, command->initialBalance);
        this->repository->save(account);
    }
}

final class AccountProjector
{
    #[AsEventListener]
    public function onAccountOpened(AccountOpened \$event): void
    {
        // Update read model...
    }
}

\(commandBus = new InMemoryCommandBus();\)eventBus = new InMemoryEventBus();

\$registrar = new AttributeBusRegistrar(commandBus: commandBus, eventBus: eventBus);
registrar->register(new OpenAccountHandler(repository), new AccountProjector());

\$commandBus->dispatch(new OpenAccount('acc-101', 1000));
```

---

### 5. Pipeline Middleware (`Time\Duration` & Logging)

Wrap `CommandBus` or `QueryBus` with composable middlewares:

```php
<?php

declare(strict_types=1);

use Proton\Command\Command;
use Proton\Middleware\LoggingMiddleware;
use Proton\Middleware\MiddlewareCommandBus;
use Proton\Middleware\TimingMiddleware;
use Proton\Query\Query;
use Time\Duration;

\$logging = new LoggingMiddleware(
    static fn (string \$message, array \(context) => error_log(\)message),
);

\$timing = new TimingMiddleware(
    static function (Command|Query message, Duration duration): void {
        // Record execution metrics using PHP 8.6 Time\Duration
    },
);

\$bus = new MiddlewareCommandBus(commandBus, logging, \(timing);\)bus->dispatch(new OpenAccount('acc-102', 250));
```

---

## Development (Docker)

This repository includes a **PHP 8.6 CLI** Docker setup for local development and CI parity:

```bash
# Build the PHP 8.6 container
docker compose build

# Install dependencies
docker compose run --rm php composer install

# Run all quality checks (PHPStan + PHPUnit)
docker compose run --rm php composer check

# Or run individually
docker compose run --rm php composer analyse
docker compose run --rm php composer test
```

## License

MIT
