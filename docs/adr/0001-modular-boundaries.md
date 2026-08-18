# ADR-0001: Modular Architecture Boundaries

**Status:** Approved
**Date:** 2026-08-18
**Context:** F1.2 — Estrutura modular e testes de arquitetura

## Problem

The previous incarnation of JMF Customer Intelligence suffered from architectural erosion: vertical-specific code leaked into the core, making it impossible to add a new vertical without risking regression. The Core accumulated domain concepts that should have been isolated. This architectural debt made the entire system harder to test, evolve, and maintain.

## Solution

Implement a **modular monolith architecture** with enforced boundaries:

1. **Clear module hierarchy:**
   - `Core/` — universal abstractions, tenant isolation, event catalog
   - `Intelligence/` — analytical domains (Customer, Product, Market, Opportunity)
   - `Measurement/` — attribution, feedback, outcome capture
   - `Integration/` — adapters, API contracts, webhook handling
   - `Verticals/` — sector-specific implementation (Retail, Insurance, CRM, etc.)

2. **Communication via Contracts only:**
   - Modules import only `OutherModule\Contracts\*`
   - Implementation details (`Domain/`, `Application/`, `Infrastructure/`) are private

3. **Automated enforcement:**
   - Deptrac validates dependency rules at build time
   - PHPStan level 8 enforces type safety in Domain/Application layers
   - Lexical test prevents forbidden vertical terms in Core

## Architecture Layers (Standard Anatomy)

Every module follows the same internal structure:

```
modules/<Name>/
├── Contracts/          # Public API: interfaces, DTOs
├── Domain/             # Business rules, pure, framework-agnostic
├── Application/        # Use cases, orchestration, transactions
├── Infrastructure/     # Persistence, HTTP clients, adapters
├── Http/               # Controllers, requests, resources, routes
├── Console/            # Artisan commands
├── Jobs/               # Queueable jobs
├── Database/           # Migrations, seeders
├── Config/             # Configuration, rulesets
├── Tests/              # Unit, integration, contract tests
└── <Name>ServiceProvider.php
```

## Dependency Rules (14 Prohibitions from ARCHITECTURE.md §9)

| # | Rule | Enforcement |
|---|---|---|
| 1 | Core ↛ Verticals | Deptrac |
| 2 | Core ↛ Intelligence | Deptrac |
| 3 | Core ≠ Vertical vocabulary | Lexical test |
| 4 | Vertical ↛ other Module's Domain/Infra | Deptrac |
| 5 | Vertical ↛ Vertical | Deptrac |
| 6 | Domain ↛ Eloquent, Facade, Request, Job, Cache | Purity test |
| 7 | Domain ≠ Docker references | Lexical test |
| 8 | Multi-tenant queries without tenant context | Global scope + test |
| 9 | Migration ↛ alter Core table | Convention + review |
| 10 | Controller ≠ business logic | Review + cyclomatic complexity |
| 11 | HTTP call ∉ database transaction | Review + integration test |
| 12 | Secret ∉ Dockerfile/compose/repo | Gitleaks in CI |
| 13 | PII ∉ log | Log redactor + test |
| 14 | Affiliate provider ∉ Core | Lexical test |

## Adding a New Rule

To add an architectural rule:

1. **Document it** in `ARCHITECTURE.md §9` with number, description, motivation, detection method
2. **Implement detection:**
   - **Dependency rule** → Update `deptrac.yaml` layers and rules
   - **Lexical rule** → Add term to `docs/glossary/forbidden-core-terms.txt`
   - **Purity rule** → Add namespace check to `tests/Architecture/DomainPurityTest.php`
   - **Structural rule** → Add directory check to `tests/Architecture/ModuleStructureTest.php`
3. **Add fixture** in `tests/Architecture/ArchitectureBarrierTest.php` to verify the tool catches violations
4. **Run tests:** `composer test && composer architecture && composer analyse`
5. **Update CI** in `.github/workflows/ci.yml` if new tool is required

## Benefits

- **Isolation:** Changing a vertical never risks the Core
- **Testability:** Pure Domain layer has no framework dependencies
- **Reusability:** Intelligence domains can be used by any vertical
- **Growth:** New verticals follow established patterns, not conventions
- **Safety:** Architectural violations fail the build, not the QA sprint

## References

- `ARCHITECTURE.md §5.4` — Standard module anatomy
- `ARCHITECTURE.md §8` — Allowed dependencies
- `ARCHITECTURE.md §9` — Prohibited dependencies
- `ARCHITECTURE.md §35` — Directory structure
- `ROADMAP.md F1.2` — Implementation details
- `docs/runbooks/architecture-tests.md` — How to run tests
