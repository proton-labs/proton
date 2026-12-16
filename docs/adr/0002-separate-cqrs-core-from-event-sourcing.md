# 2. Separate CQRS Core (`proton`) from Event Sourcing (`neutron`)

Date: 2026-12-16

## Status

Accepted

## Context

While CQRS and Event Sourcing are frequently used together, many applications adopt CQRS with traditional state-based persistence (e.g., SQL/ORM) without Event Sourcing. Including `EventStore`, `SnapshotStore`, `EventSourcedAggregateRoot`, and event-sourced repositories inside `proton` would bloat the core library and invert the dependency direction with `proton-labs/neutron`.

## Decision

1. Keep `proton-labs/proton` strictly focused on core **CQRS** primitives: `Command`, `Query`, `Event`, `Domain` (`AggregateRoot`), `Attribute`, `Bus`, and `Middleware`.
2. Move all Event Sourcing concerns (`EventSourcedAggregateRoot`, `EventStore`, `SnapshotStore`, `EventSourcedRepository`) to the dedicated **[proton-labs/neutron](https://github.com)** package, which depends on `proton-labs/proton`.

## Consequences

- **Positive**: Clean unidirectional dependency graph (`neutron` -> `proton`).
- **Positive**: State-based CQRS projects do not carry unused Event Sourcing abstractions.
- **Negative**: Event-sourced projects need to install both `proton-labs/proton` and `proton-labs/neutron`.
