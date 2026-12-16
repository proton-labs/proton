# Proton

[![PDS Skeleton](https://shields.io)](https://github.com/php-pds/skeleton)
[![PHP Version](https://shields.io)](https://php.net)
[![License](https://shields.io)](LICENSE)

Common library for **CQRS** projects built for **PHP 8.6+**.

> Looking for Event Store & Snapshot persistence? Check out **[proton-labs/neutron](https://github.com/proton-labs/neutron)**, which builds directly on top of Proton's domain contracts.

## Features

- **Zero runtime dependencies** — pure PHP 8.6+ primitives (`\SortDirection`, `clamp()`, `Time\Duration`, Partial Function Application `(?)`, and `readonly` property defaults)
- **CQRS Contracts & Buses** — `InMemoryCommandBus`, `InMemoryQueryBus`, and `InMemoryEventBus`
- **Domain Building Blocks** — `AggregateRoot` and `EventSourcedAggregateRoot`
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
        public string \$accountId,
        public int \$initialBalance,
    ) {}
}

final readonly class ListAccounts implements Query
{
    public Pagination \$pagination;

    public function __construct(int page = 1, int perPage = 20)
    {
        this->pagination = new Pagination(page, perPage, 'created_at', SortDirection::Descending);
    }
}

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

### 2. Aggregate Root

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

    protected function applyAccountOpened(AccountOpened \$event): void
    {
        this->id = event->aggregateId;
        this->balance = event->initialBalance;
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
    public function __construct(private InMemoryEventBus \$eventBus) {}

    public function __invoke(OpenAccount \$command): void
    {
        \$account = BankAccount::open(command->accountId, command->initialBalance);
        this->eventBus->publish(...account->pullEvents());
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
registrar->register(new OpenAccountHandler(eventBus), new AccountProjector());

\$commandBus->dispatch(new OpenAccount('acc-101', 1000));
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

MIT
