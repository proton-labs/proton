# C4 Architecture Model — Proton

This document describes the architecture of **proton-labs/proton** using the **C4 Model** (Levels 1–3).

---

## Level 1: System Context

Shows how a consumer PHP 8.6+ application interacts with **Proton** and its companion Event Sourcing package **Neutron**.

```mermaid
C4Context
    title System Context Diagram — Proton CQRS Core

    Person(dev, "Application Developer", "Builds CQRS / DDD applications in PHP 8.6+")

    System(app, "Consumer Application", "Domain logic, Command/Query Handlers, Projectors, and Infrastructure")
    System(proton, "proton-labs/proton", "Zero-dependency CQRS core library (Commands, Queries, Events, Buses, Middleware)")
    System_Ext(neutron, "proton-labs/neutron", "Optional Event Sourcing extension (EventStore, Snapshots, EventSourcedRepository)")

    Rel(dev, app, "Develops")
    Rel(app, proton, "Dispatches commands/queries, publishes events, extends AggregateRoot")
    Rel(app, neutron, "Persists & reconstitutes event-sourced aggregates (optional)")
    Rel(neutron, proton, "Extends AggregateRoot & publishes DomainEvents")
```

---

## Level 2: Ecosystem & Package Containers

Shows the boundary between the runtime library, optional ecosystem extensions, and the Docker/CI quality toolchain.

```mermaid
C4Container
    title Container / Package Ecosystem Diagram

    Container(core, "Proton Runtime Library", "PHP 8.6+", "src/ — Zero-dependency CQRS contracts, in-memory buses, attributes & middleware")
    Container(neutron_pkg, "Neutron Event Store", "PHP 8.6+", "Separate package providing EventStore, SnapshotStore & EventSourcedRepository")
    Container(ci, "Quality & Release Pipeline", "Docker / GitHub Actions", "PHPStan (max), Deptrac, PHPUnit 12, and automated tag releases")

    Rel(neutron_pkg, core, "Depends on (composer require proton-labs/proton)")
    Rel(ci, core, "Validates types, layer boundaries, and unit tests")
```

---

## Level 3: Component Diagram (Internal Layers)

Maps directly to the 7 architectural layers inside `src/` enforced by **`deptrac.yaml`**.

```mermaid
C4Component
    title Component Diagram — Proton Internal Layers (Deptrac Enforced)

    Container_Boundary(proton_src, "Proton Core (src/)") {
        Component(command, "Command Layer", "Proton\Command", "Command, CommandHandler, CommandBus contracts")
        Component(query, "Query Layer", "Proton\Query", "Query, QueryHandler, QueryBus contracts & Pagination (\SortDirection, clamp)")
        Component(event, "Event Layer", "Proton\Event", "DomainEvent (readonly defaults), EventListener, EventBus contracts")
        Component(domain, "Domain Layer", "Proton\Domain", "AggregateRoot for recording and pulling domain events")
        Component(attribute, "Attribute Layer", "Proton\Attribute", "#[AsCommandHandler], #[AsQueryHandler], #[AsEventListener]")
        Component(bus, "Bus Layer", "Proton\Bus", "InMemoryCommandBus, InMemoryQueryBus, InMemoryEventBus, AttributeBusRegistrar")
        Component(middleware, "Middleware Layer", "Proton\Middleware", "MiddlewareCommandBus, MiddlewareQueryBus, TimingMiddleware (Time\Duration), LoggingMiddleware")
    }

    Rel(domain, event, "Records")
    Rel(attribute, command, "Targets")
    Rel(attribute, query, "Targets")
    Rel(attribute, event, "Targets")
    Rel(bus, command, "Dispatches")
    Rel(bus, query, "Asks")
    Rel(bus, event, "Publishes")
    Rel(bus, attribute, "Scans via reflection")
    Rel(middleware, command, "Intercepts")
    Rel(middleware, query, "Intercepts")
```

---

## Level 4: Code (Key Abstractions)

Detailed class-level contracts are documented in:
- [`README.md`](../../README.md) — Quick Start & usage examples
- [`docs/adr/`](../adr/README.md) — Architecture Decision Records
- [`deptrac.yaml`](../../deptrac.yaml) — Machine-verified dependency rules
