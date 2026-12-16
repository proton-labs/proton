# 3. Enforce Layered Architecture Boundaries with Deptrac and PHPStan Max

Date: 2026-12-16

## Status

Accepted

## Context

In a shared architectural library, accidental coupling between layers (such as domain objects referencing buses or middlewares) quickly erodes maintainability and violates dependency inversion principles.

## Decision

1. Organize `src/` into seven explicit architectural layers: `Command`, `Query`, `Event`, `Domain`, `Attribute`, `Bus`, and `Middleware`.
2. Enforce strict dependency rules via `deptrac.yaml`:
   - `Command`, `Query`, and `Event` have zero internal dependencies.
   - `Domain` may only depend on `Event`.
   - `Attribute` may only depend on `Command`, `Query`, and `Event`.
   - `Middleware` may only depend on `Command` and `Query`.
   - `Bus` acts as the composition layer connecting `Command`, `Query`, `Event`, and `Attribute`.
3. Gate all changes in CI using `composer check`, running PHPStan (`level: max` with `strict-rules`), Deptrac, and PHPUnit 12.

## Consequences

- **Positive**: Architectural boundaries are automatically verified on every commit and pull request.
- **Positive**: High confidence when refactoring or adding new adapters.
- **Negative**: Contributors must keep PHPDoc types and layer boundaries strict to pass CI.
