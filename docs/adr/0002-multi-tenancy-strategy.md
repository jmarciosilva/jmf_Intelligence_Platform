# ADR-0002: Multi-Tenancy Strategy

**Date:** 2026-08-18

**Status:** Accepted

**Context:**

JMF Intelligence Platform must support multiple independent organizations (tenants) within a single deployment. Each tenant's data must be isolated from all others through automatic enforcement at the database and application layers.

ARCHITECTURE.md §10 defines 8 layers of defense for tenant isolation. This ADR documents the implementation strategy for layers 1-4, which are established in F1.3.

**Decision:**

We implement database-level multi-tenancy using a single database, single schema, with `tenant_id` as a discriminator column in all data tables. Isolation is enforced through:

1. **Tenant Context** — immutable, request-scoped state identifying the active tenant
2. **Global Scope** — automatic query filtering by `tenant_id` via Eloquent global scopes
3. **Auto-fill** — tenant_id populated automatically on model creation
4. **Exception** — `TenantContextMissingException` on operations without context

**Consequences:**

### Tenant Table

The `tenants` table is the **sole exception** — it contains **no** `tenant_id` column:

```sql
CREATE TABLE tenants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) UNIQUE,
  slug VARCHAR(64) UNIQUE,
  name VARCHAR(191),
  status VARCHAR(32) DEFAULT 'active',
  settings JSON,
  identity_salt VARBINARY(255),
  event_retention_days SMALLINT UNSIGNED DEFAULT 180,
  created_at DATETIME(3),
  updated_at DATETIME(3)
);
```

**Never add `tenant_id` to the `tenants` table.** A tenant is the root of isolation, not subject to it.

### Multi-Tenant Tables

Every table created after F1.3 that holds tenant-scoped data must follow this pattern:

```sql
CREATE TABLE <table> (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  -- ... columns specific to this entity
  created_at DATETIME(3),
  updated_at DATETIME(3),
  UNIQUE KEY uq_<table>_tenant_<natural_key> (tenant_id, ...),
  KEY ix_<table>_tenant_<predicate> (tenant_id, ...),
  CONSTRAINT fk_<table>_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);
```

**Every index must start with `tenant_id`** (except where explicitly documented in SYSTEM_DESIGN.md §12.1.1).

### TenantContext Lifecycle

**TenantContext** is immutable and request-scoped:

```php
// In middleware or resolver:
TenantContext::set($tenantId);

// Anywhere in request:
$currentTenantId = TenantContext::tenantId(); // Never null if set

// After request (via queue middleware or manually):
TenantContext::reset();
```

**Rules:**

- Set exactly once per request/job
- Cannot be changed after set (same value allowed, different value throws)
- Must be set **before** any multi-tenant query
- Absence throws `TenantContextMissingException`
- Never set from request body (always from authentication/resolution)

### BelongsToTenant Trait

Every multi-tenant Eloquent model uses the `BelongsToTenant` trait:

```php
class Customer extends Model
{
    use BelongsToTenant;
}
```

This trait:

1. **Applies global scope** — `Customer::all()` automatically filters by `TenantContext::tenantId()`
2. **Auto-fills tenant_id** — `Customer::create(['name' => '...'])` sets `tenant_id` automatically
3. **Prevents tenant_id tampering** — attempting to write a different `tenant_id` fails
4. **Requires context** — absence of context throws `TenantContextMissingException`

### Tenant Status

Tenant has three states:

| Status | Read | Write |
|---|---|---|
| `active` | ✅ | ✅ |
| `suspended` | ✅ | ❌ (blocked at application layer) |
| `archived` | ❌ (blocked at application layer) | ❌ |

Implementation: Status is **not** a hard database constraint. Instead, guards at the application layer check status and throw appropriate exceptions.

### Settings

Each tenant has a JSON `settings` column containing configuration:

```json
{
  "timezone": "America/Sao_Paulo",
  "currency": "BRL",
  "locale": "pt-BR",
  "attribution": { "conversion_window_days": 30, "click_window_days": 7 },
  "identity": { "resolution_key": "email" },
  "late_event_window_days": 30,
  "score": { "freshness_hours": 24 },
  "opportunity": { "max_open_per_subject": 3, "max_open_per_tenant": 10000 },
  "curation": { "auto_publish_value_ceiling": 500.0, "auto_publish_confidence_floor": 0.7 }
}
```

Settings are **not** enforced at database layer; they are advisory for application logic. Unknown keys are rejected with 422 Unprocessable Entity.

### Jobs and Long-Running Processes

Long-running processes (queue workers, scheduler) must re-establish `TenantContext` explicitly:

```php
class ProcessEventJob implements ShouldQueue
{
    public function __construct(public int $tenantId, public string $eventId) {}

    public function handle(): void
    {
        TenantContext::set($this->tenantId);
        try {
            // Process event
        } finally {
            TenantContext::reset();
        }
    }
}
```

**Context does not serialize into jobs.** It is **explicit** — every job carries its tenant identifier in the payload.

### Tests

All tests of multi-tenant models must:

1. Create fixture tenants
2. Set context to tenant A
3. Create data belonging to tenant A
4. Assert tenant A sees only its data
5. Switch to tenant B
6. Assert tenant B sees only its data
7. Assert tenant A does not see tenant B's data (negative test)
8. Test that removing global scope reveals the vulnerability (meta-test)

**Example:**

```php
public function test_customer_isolation_by_tenant(): void
{
    $tenant1 = Tenant::create([...]);
    $tenant2 = Tenant::create([...]);

    TenantContext::set($tenant1->id);
    $customer1 = Customer::create(['name' => 'John']);

    TenantContext::reset();
    TenantContext::set($tenant2->id);
    $customer2 = Customer::create(['name' => 'Jane']);

    TenantContext::reset();
    TenantContext::set($tenant1->id);
    $results = Customer::all();
    $this->assertCount(1, $results);
    $this->assertEquals('John', $results[0]->name);
}
```

### Exceptions

- `TenantContextMissingException` — thrown when a multi-tenant query or creation is attempted without context
- `TenantMismatchException` — thrown when attempting to write `tenant_id` different from context (future, in BelongsToTenant)
- `TenantSuspendedException` — thrown when ingestión is attempted on a suspended tenant (F2.1)
- `TenantArchivedException` — thrown when any API operation is attempted on an archived tenant (F2.1+)

### No Overrides in This Phase

This phase establishes the foundation. Do **not**:

- Bypass global scope without explicit `withoutGlobalScopes()` in tests
- Set `tenant_id` directly in create/update operations
- Query without context even "for testing"
- Create tables with multi-tenant data but no `tenant_id`
- Implement per-tenant rate limiting (technical rate limit applies globally)
- Implement per-tenant credentials (F1.5 is the phase for that)

---

**Related ADRs:** ADR-0001 (Modular Boundaries)

**Related ARCHITECTURE Sections:** §10 (Multi-tenancy), §11 (Tenant/Organization)

**Related SYSTEM_DESIGN Sections:** §7.1 (Tenancy schema), §12.1 (Index conventions)
