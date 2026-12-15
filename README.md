# Proton

Common library for CQRS & Event Sourcing projects built for **PHP 8.6+**.

## Features
* **Command, Query & Event contracts** with strict typing
* **AggregateRoot & EventSourcedAggregateRoot** base classes
* **In-memory buses** leveraging PHP 8.6 Partial Function Application (`?`) and `Time\Duration` telemetry
* **Native PHP 8.6 primitives**: `\SortDirection`, `clamp()`, and `readonly` property defaults

## Installation
```bash
composer require proton-labs/proton
```

## License
MIT
