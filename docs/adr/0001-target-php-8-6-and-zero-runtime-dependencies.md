# 1. Target PHP 8.6+ with Zero Runtime Dependencies

Date: 2026-12-16

## Status

Accepted

## Context

Proton serves as a foundational library for CQRS applications. Adding third-party runtime dependencies (such as PSR containers, PSR loggers, or framework-specific packages) introduces version conflicts and couples domain projects to external ecosystems. At the same time, PHP 8.6 provides native language primitives that eliminate the need for boilerplate utility classes.

## Decision

1. Require `php: ^8.6` as the minimum runtime version and maintain zero packages in `composer.json` `require` section.
2. Leverage native PHP 8.6 features directly in the core contracts and implementations:
   - `\SortDirection` and `clamp()` in `Proton\Query\Pagination`
   - `Time\Duration` for execution telemetry in `InMemoryCommandBus` and `TimingMiddleware`
   - Partial Function Application (`?`) for clean handler registration
   - Default values on `readonly` properties in `DomainEvent`
3. Use plain PHP `callable` signatures in buses and middlewares so consumers can easily adapt any PSR or framework implementation without hard coupling.

## Consequences

- **Positive**: Zero dependency conflicts in consumer projects; minimal memory footprint and maximum type safety.
- **Positive**: Modern, idiomatic PHP 8.6 codebase without legacy polyfills.
- **Negative**: Projects running on PHP 8.5 or older cannot upgrade to Proton v2.0+.
