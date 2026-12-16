# Changelog

All notable changes to this project will be documented in this file.

## - 2026-12-16

Complete rewrite targeting **PHP 8.6+**.

### Features

- **command**: add Command, CommandHandler and CommandBus contracts (ecc32cf)
- **query**: add Query contracts and Pagination using SortDirection (b9789a8)
- **event**: add DomainEvent, EventListener and EventBus contracts (5fa2256)
- **domain**: add AggregateRoot and EventSourcedAggregateRoot (f65221f)
- **bus**: add InMemoryCommandBus, InMemoryQueryBus and InMemoryEventBus (5f6e823)
- **attribute**: add AsCommandHandler, AsQueryHandler and AsEventListener attributes (b00ca36)
- **bus**: add AttributeBusRegistrar for automatic handler discovery (4071845)
- **event-store**: add EventStore contract and ConcurrencyException (9d9d894)
- **snapshot**: add Snapshot value object and SnapshotStore contract (033b1ec)
- **event-store**: add InMemoryEventStore with optimistic concurrency check (599c89d)
- **snapshot**: add InMemorySnapshotStore implementation (5550f8f)
- **domain**: add replay() method to EventSourcedAggregateRoot (a7de2cd)
- **repository**: add generic EventSourcedRepository with snapshot and EventBus integration (05d0b1e)
- **middleware**: add CommandMiddleware, QueryMiddleware and pipeline buses (3e8af8c)
- **middleware**: add TimingMiddleware with Time\Duration and LoggingMiddleware (54f0bae)

### Bug Fixes

- **docker**: install mbstring extension required by PHPUnit (f4b6713)
- **test**: assert Time\Duration properties instead of non-existent inNanoseconds() (52397ab)
- **test**: remove broken XMLSchema namespace attribute in phpunit.xml.dist (ac40118)
- **snapshot**: clone aggregate instances in InMemorySnapshotStore to prevent reference mutation (d998387)
- **middleware**: rename QueryMiddleware::handle() to ask() to avoid void/mixed return type conflict (bbf9d19)
- **phpstan**: eliminate dynamic method calls and void return mismatch (49eb186)

