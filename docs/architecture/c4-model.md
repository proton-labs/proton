# C4 Architecture Model — Proton

This document describes the architecture of **proton-labs/proton** using the **C4 Model** (Levels 1–3).

---

## Level 1: System Context

Shows how a consumer PHP 8.6+ application interacts with **Proton** and its companion Event Sourcing package **Neutron**.

```mermaid
flowchart TD
    dev["<b>Application Developer</b><br/><i>[Person]</i><br/>Builds CQRS / DDD apps in PHP 8.6+"]
    app["<b>Consumer Application</b><br/><i>[Software System]</i><br/>Domain logic, Handlers, Projectors & Infrastructure"]
    proton["<b>proton-labs/proton</b><br/><i>[Software System]</i><br/>Zero-dependency CQRS core library"]
    neutron["<b>proton-labs/neutron</b><br/><i>[External System]</i><br/>Optional Event Sourcing & Event Store extension"]

    dev -->|Develops| app
    app -->|Uses CQRS core| proton
    app -->|Persists events| neutron
    neutron -->|Extends AggregateRoot| proton

    classDef person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef ext fill:#666666,stroke:#444444,color:#ffffff

    class dev person
    class app,proton system
    class neutron ext
```

---

## Level 2: Ecosystem & Package Containers

Shows the boundary between the runtime library, optional ecosystem extensions, and the Docker/CI quality toolchain.

```mermaid
flowchart TD
    core["<b>Proton Runtime Library</b><br/><i>[Container: PHP 8.6+]</i><br/>src/ — CQRS contracts, in-memory buses, attributes & middleware"]
    neutron_pkg["<b>Neutron Event Store</b><br/><i>[Container: PHP 8.6+]</i><br/>Separate package with EventStore, SnapshotStore & Repository"]
    ci["<b>Quality & Release Pipeline</b><br/><i>[Container: Docker / GitHub Actions]</i><br/>PHPStan (max), Deptrac, PHPUnit 12 & tag releases"]

    neutron_pkg -->|Depends on| core
    ci -->|Validates| core

    classDef container fill:#438dd5,stroke:#2e6295,color:#ffffff
    class core,neutron_pkg,ci container
```

---

## Level 3: Component Diagram (Internal Layers)

Maps directly to the 7 architectural layers inside `src/` enforced by **`deptrac.yaml`**.

```mermaid
flowchart TD
    subgraph proton_src ["Proton Core (src/) — Deptrac Enforced Layers"]
        direction TB

        subgraph top_layers ["Composition & Interception"]
            direction LR
            middleware["<b>Middleware Layer</b><br/><i>[Proton\Middleware]</i><br/>MiddlewareCommandBus, MiddlewareQueryBus,<br/>TimingMiddleware, LoggingMiddleware"]
            bus["<b>Bus Layer</b><br/><i>[Proton\Bus]</i><br/>InMemoryCommandBus, InMemoryQueryBus,<br/>InMemoryEventBus, AttributeBusRegistrar"]
        end

        subgraph mid_layers ["Domain & Discovery"]
            direction LR
            domain["<b>Domain Layer</b><br/><i>[Proton\Domain]</i><br/>AggregateRoot"]
            attribute["<b>Attribute Layer</b><br/><i>[Proton\Attribute]</i><br/>#[AsCommandHandler], #[AsQueryHandler],<br/>#[AsEventListener]"]
        end

        subgraph core_contracts ["Core Contracts (Zero Dependencies)"]
            direction LR
            command["<b>Command Layer</b><br/><i>[Proton\Command]</i><br/>Command, CommandHandler, CommandBus"]
            query["<b>Query Layer</b><br/><i>[Proton\Query]</i><br/>Query, QueryHandler, QueryBus, Pagination"]
            event["<b>Event Layer</b><br/><i>[Proton\Event]</i><br/>DomainEvent, EventListener, EventBus"]
        end

        middleware -->|Intercepts| command
        middleware -->|Intercepts| query

        bus -->|Dispatches| command
        bus -->|Asks| query
        bus -->|Publishes| event
        bus -->|Scans| attribute

        domain -->|Records| event

        attribute -->|Targets| command
        attribute -->|Targets| query
        attribute -->|Targets| event
    end

    classDef component fill:#85bbf0,stroke:#5d82a8,color:#000000
    class middleware,bus,domain,attribute,command,query,event component
```

---

## Level 4: Code (Key Abstractions)

Detailed class-level contracts are documented in:
- [`README.md`](../../README.md) — Quick Start & usage examples
- [`docs/adr/`](../adr/README.md) — Architecture Decision Records
- [`deptrac.yaml`](../../deptrac.yaml) — Machine-verified dependency rules
