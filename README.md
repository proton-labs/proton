# Proton

[![PDS Skeleton](https://img.shields.io/badge/pds-skeleton-blue.svg?style=flat)](https://github.com/php-pds/skeleton)
[![PHP Version](https://img.shields.io/badge/%5E8.6-blue?logo=php&label=php&color=%23777BB4)](https://php.net)
[![GitHub License](https://img.shields.io/github/license/proton-labs/proton)](LICENSE)

Common library for **CQRS** projects built for **PHP 8.6+**.

> Looking for Event Sourcing, Event Store & Snapshots? Check out **[proton-labs/neutron](https://github.com)**, which extends Proton's `AggregateRoot`.

## Features

- **Zero runtime dependencies** — pure PHP 8.6+ primitives (`\SortDirection`, `clamp()`, `Time\Duration`, Partial Function Application `(?)`, and `readonly` property defaults)
- **CQRS Contracts & Buses** — `InMemoryCommandBus`, `InMemoryQueryBus`, and `InMemoryEventBus`
- **Domain Building Blocks** — lightweight `AggregateRoot` for recording and pulling domain events
- **Attribute-driven discovery** — `#[AsCommandHandler]`, `#[AsQueryHandler]`, and `#[AsEventListener]` with automatic parameter type inference
- **Pipeline Middleware** — composable `MiddlewareCommandBus` and `MiddlewareQueryBus` with built-in `TimingMiddleware` (`Time\Duration`) and `LoggingMiddleware`
- **Architecture & Quality** — verified with PHPStan (`level: max`), Deptrac, and PHPUnit 12

## Installation

```bash
composer require proton-labs/proton
```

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

final readonly class OpenAccount implements Command
{
    public function __construct(
        public string $accountId,
        public int $initialBalance,
    ) {}
}

final readonly class ListAccounts implements Query
{
    public Pagination $pagination;

    public function __construct(int $page = 1, int $perPage = 20)
    {
        $this->pagination = new Pagination($page, $perPage, 'created_at', SortDirection::Descending);
    }
}

final readonly class AccountOpened extends DomainEvent
{
    public function __construct(
        string $accountId,
        public int $initialBalance,
    ) {
        parent::__construct($accountId);
    }
}
```

### 2. Aggregate Root

```php
<?php

declare(strict_types=1);

use Proton\Domain\AggregateRoot;

final class BankAccount extends AggregateRoot
{
    private function __construct(
        private readonly string $id,
        private int $balance,
    ) {}

    public static function open(string $id, int $initialBalance): self
    {
        $account = new self($id, $initialBalance);
        $account->record(new AccountOpened($id, $initialBalance));

        return $account;
    }

    public function aggregateId(): string
    {
        return $this->id;
    }

    public function balance(): int
    {
        return $this->balance;
    }
}
```

### 3. Attribute-Based Handler Registration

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
    public function __construct(private InMemoryEventBus $eventBus) {}

    public function __invoke(OpenAccount $command): void
    {
        $account = BankAccount::open($command->accountId, $command->initialBalance);
        $this->eventBus->publish(...$account->pullEvents());
    }
}

final class AccountProjector
{
    #[AsEventListener]
    public function onAccountOpened(AccountOpened $event): void
    {
        // Update read model...
    }
}

$commandBus = new InMemoryCommandBus();
$eventBus = new InMemoryEventBus();

$registrar = new AttributeBusRegistrar(commandBus: $commandBus, eventBus: $eventBus);
$registrar->register(new OpenAccountHandler($eventBus), new AccountProjector());

$commandBus->dispatch(new OpenAccount('acc-101', 1000));
```

### 4. Pipeline Middleware (`Time\Duration` & Logging)

```php
<?php

declare(strict_types=1);

use Proton\Command\Command;
use Proton\Middleware\LoggingMiddleware;
use Proton\Middleware\MiddlewareCommandBus;
use Proton\Middleware\TimingMiddleware;
use Proton\Query\Query;
use Time\Duration;

$logging = new LoggingMiddleware(
    static fn (string $message, array $context) => error_log($message),
);

$timing = new TimingMiddleware(
    static function (Command|Query $message, Duration $duration): void {
        // Record execution metrics using PHP 8.6 Time\Duration
    },
);

$bus = new MiddlewareCommandBus($commandBus, $logging, $timing);
$bus->dispatch(new OpenAccount('acc-102', 250));
```

## Architecture & Documentation

- **[C4 Architecture Model](docs/architecture/c4-model.md)** — System Context, Ecosystem Containers, and Component diagrams
- **[Architecture Decision Records (ADRs)](docs/adr/README.md)** — key design decisions behind v2.0.0
- **[Layer Boundaries](deptrac.yaml)** — Deptrac dependency rules enforced in CI

## Development (Docker)

```bash
# Build the PHP 8.6 container
docker compose build

# Install dependencies
docker compose run --rm php composer install

# Run all quality checks (PHPStan + Deptrac + PHPUnit)
docker compose run --rm php composer check
```

## License

[![GitHub License](https://img.shields.io/github/license/proton-labs/proton)](LICENSE)
