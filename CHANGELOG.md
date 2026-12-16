# Changelog

All notable changes to this project will be documented in this file.

## - 2026-12-16

Complete rewrite targeting **PHP 8.6+** as a clean, zero-dependency **CQRS** core library.

### Features

- **command**: add `Command`, `CommandHandler`, and `CommandBus` contracts
- **query**: add `Query`, `QueryHandler`, `QueryBus` contracts and `Pagination` using native `\SortDirection` and `clamp()`
- **event**: add `DomainEvent` (with PHP 8.6 `readonly` property defaults), `EventListener`, and `EventBus` contracts
- **domain**: add lightweight `AggregateRoot` for recording and pulling domain events
- **attribute**: add `#[AsCommandHandler]`, `#[AsQueryHandler]`, and `#[AsEventListener]` attributes
- **bus**: add `InMemoryCommandBus`, `InMemoryQueryBus`, `InMemoryEventBus` (with Partial Function Application and `Time\Duration` telemetry), and `AttributeBusRegistrar`
- **middleware**: add `CommandMiddleware`, `QueryMiddleware`, pipeline buses, `TimingMiddleware`, and `LoggingMiddleware`

### Tooling & Quality

- Add PHP 8.6 Docker & Docker Compose development environment
- Add PHPStan (`level: max` + `strict-rules`), Deptrac architecture verification, and PHPUnit 12 test suite
- Add automated GitHub Actions CI and tag-based Release workflows
- Add C4 architecture model diagrams and Architecture Decision Records (ADRs)
