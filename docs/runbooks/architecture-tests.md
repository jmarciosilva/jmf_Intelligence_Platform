# Architecture Tests Runbook

This runbook explains how to run and understand the architecture tests that guard the modular boundaries defined in F1.2.

## Quick Start

Run all checks in the container:

```bash
# Inside container (via docker compose exec)
composer test                  # Full suite: Unit + Feature + Architecture
php artisan test --testsuite=Architecture   # Architecture suite only
composer architecture          # Run Deptrac only
composer analyse               # Run PHPStan static analysis
composer lint:check            # Check code style compliance
```

> Until F1.3.1 this section claimed `composer test` ran the architecture tests, and it did not:
> `phpunit.xml` registered only the `Unit` and `Feature` suites, and CI invoked the five architecture
> files by explicit path. A new architecture test would silently not run until someone edited the
> workflow. `tests/Architecture` is now a first-class testsuite, and CI selects it by name.

Or from your host (using docker compose):

```bash
# From Windows/host
docker compose exec app composer test
docker compose exec app composer architecture
docker compose exec app composer analyse
docker compose exec app composer lint:check
```

## Individual Tests

### Module Structure Test

Validates that the `modules/` directory exists with the expected structure per `ARCHITECTURE.md §35`.

```bash
docker compose exec app ./vendor/bin/phpunit tests/Architecture/ModuleStructureTest.php
```

**What it checks:**
- Core module exists with Contracts, Domain, Application, Infrastructure
- Intelligence domains (Customer, Product, Market, Opportunity) exist
- Measurement module exists
- Integration module exists
- Verticals (Retail, Insurance, Crm, Marketplace, Beauty, Affiliate) exist
- PSR-4 autoload configuration maps all modules
- Each module has a ServiceProvider

**Expected output:** All assertions pass ✓

### Core Lexical Test

Ensures no forbidden vertical vocabulary appears in the Core module.

```bash
docker compose exec app ./vendor/bin/phpunit tests/Architecture/CoreLexicalTest.php
```

**What it checks:**
- Scans all `.php` files in `modules/Core/`
- Searches for forbidden terms from `docs/glossary/forbidden-core-terms.txt`
- Fails if any forbidden term is found (case-insensitive, word-boundary match)

**Expected output:** No violations detected

**If it fails:**
- Check which term was found: `grep -r "term_name" modules/Core/`
- Move the file/class to the appropriate vertical module
- If the term should be allowed, update the glossary (rare, requires ADR)

### Domain Purity Test

Ensures Domain and Application layers don't import Laravel framework or Eloquent.

```bash
docker compose exec app ./vendor/bin/phpunit tests/Architecture/DomainPurityTest.php
```

**What it checks (Prohibited imports in §9 #6):**
- `Illuminate\Database\Eloquent`
- `Illuminate\Support\Facades`
- `Illuminate\Http\Request`
- `Illuminate\Bus\Queueable`
- `Illuminate\Support\Facades\Cache`
- `Illuminate\Queue\SerializesModels`

**Expected output:** All domains pass purity check ✓

**If it fails:**
- Move framework-dependent code to `Infrastructure/` layer
- Use dependency injection to pass Eloquent models to Domain (if necessary)
- Example fix:
  ```php
  // ❌ WRONG (in Domain)
  use Illuminate\Database\Eloquent\Model;
  
  // ✅ RIGHT (in Application)
  namespace Jmf\Intelligence\Customer\Application;
  use Jmf\Intelligence\Customer\Domain\CustomerScore;
  
  class UpdateCustomerScoreHandler {
      public function handle(CustomerScore $score, EloquentUserRepository $repo): void {
          $repo->save($score);
      }
  }
  ```

### Architecture Barrier Test

Validates that architecture barriers are in place and operational.

```bash
docker compose exec app ./vendor/bin/phpunit tests/Architecture/ArchitectureBarrierTest.php
```

**What it checks:**
- ServiceProviders exist for all modules
- Domain isolation directories are separate from Infrastructure
- Deptrac configuration exists
- PHPStan configuration exists
- PSR-4 namespaces are unique and correctly mapped

**Expected output:** All barriers confirmed ✓

### Deptrac Dependency Analysis

Analyzes the dependency graph between modules using Deptrac.

```bash
docker compose exec app composer architecture
```

Or directly:

```bash
docker compose exec app ./vendor/bin/deptrac analyze
```

**Configuration:** `deptrac.yaml` (root)

**What it checks (from ARCHITECTURE.md §8 and §9):**
- Core does not import Verticals ✅
- Core does not import Intelligence ✅
- Intelligence domains don't import Verticals ✅
- Measurement doesn't import Intelligence ✅
- Verticals don't import each other ✅
- Domain doesn't import Infrastructure ✅

**Expected output:**
```
Report finished.
Report files:
  — graphviz
  — graph
Violations:   0
```

**If violations are found:**
```
Violations:   3
 1. Jmf\Core\Domain → Jmf\Verticals\Retail\Domain
 2. Jmf\Intelligence\Product\Http → Jmf\Verticals\Marketplace\Http
 3. Jmf\Measurement → Jmf\Intelligence\Customer
```

To fix:
1. Identify the violating import
2. Move the code to a `Contracts/` interface if it's meant to be shared
3. Use dependency injection and Contracts instead of direct imports
4. Re-run Deptrac to confirm ✓

### PHPStan Static Analysis

Runs type checking at level 8 on Domain/Application layers.

```bash
docker compose exec app composer analyse
```

Or directly:

```bash
docker compose exec app ./vendor/bin/phpstan analyse
```

**Configuration:** `phpstan.neon` (root)

**Scope** (as declared in `phpstan.neon` — whole module trees, not per-layer paths):
- `modules/Core` — including `Core/Tenancy/{Domain,Application,Infrastructure}` (D-27)
- `modules/Intelligence`, `modules/Measurement`, `modules/Integration`, `modules/Verticals`
- `app`

> This list previously named `modules/Core/Domain` and `modules/Core/Application` — paths that
> described neither the `phpstan.neon` in force nor, after **D-27**, the directory layout. Core
> layers live inside a submodule: `modules/Core/Tenancy/Domain`, and so on.

**Level:** 8 (strictest)

**Expected output:**
```
 -- No errors
```

**If errors are found:** Fix type hints, add missing docblocks, or adjust configuration.

### Pint Code Style

Checks and applies Laravel Pint code style rules.

```bash
# Check only
docker compose exec app composer lint:check

# Fix automatically
docker compose exec app composer lint
```

**Configuration:** Default Laravel Pint rules (no custom config file needed)

**Scope:** All PHP files in `modules/`, `app/`, `tests/`

**Expected output:**
```
✓ All files are correctly formatted.
```

## Running Tests in the CI

The CI pipeline (`.github/workflows/ci.yml`) runs these checks automatically on every push:

```yaml
- name: Architecture Tests
  run: composer test -- tests/Architecture/
  
- name: Dependency Analysis
  run: composer architecture
  
- name: Static Analysis
  run: composer analyse
  
- name: Code Style
  run: composer lint:check
```

If any check fails, the build is marked ❌ and the commit is not merged.

## Troubleshooting

### Issue: "Module namespace not found"

**Cause:** Autoload not rebuilt after composer.json change

**Fix:**
```bash
docker compose exec app composer dump-autoload
```

### Issue: "Forbidden term found in Core"

**Cause:** Vertical-specific vocabulary leaked into Core

**Fix:**
1. Identify the file: Check the test output for the file path and term
2. Move the file to the appropriate vertical module
3. Update imports in other files
4. Re-run test

### Issue: "Domain imports Facade"

**Cause:** Framework dependency snuck into pure domain logic

**Fix:**
1. Extract the Facade call to an Infrastructure adapter
2. Inject the adapter into the Domain as an interface
3. Example:
   ```php
   // ❌ WRONG (in Domain)
   Cache::get('key');
   
   // ✅ RIGHT (in Application)
   interface CacheAdapter {
       public function get(string $key): mixed;
   }
   
   class InfrastructureCacheAdapter implements CacheAdapter {
       public function get(string $key): mixed {
           return Cache::get($key);
       }
   }
   ```

### Issue: Deptrac shows violation I don't understand

**Cause:** Indirect dependency through a chain

**Fix:**
1. Run Deptrac with graphviz output to visualize the dependency graph:
   ```bash
   docker compose exec app ./vendor/bin/deptrac analyze --formatter=graphviz
   ```
2. Open the generated graph to see the full chain
3. Break the chain at the most direct point

### Issue: PHPStan reports error on a correct line

**Cause:** Larastan or generic PHPStan limitation

**Fix:**
1. Check if the error is a false positive (common with dynamic Laravel behavior)
2. Add a PHPStan ignore comment if justified:
   ```php
   /** @phpstan-ignore-next-line */
   $model = Model::find($id);
   ```
3. Document why in a comment
4. Do NOT ignore entire directories without investigation

## Maintenance

### Adding a New Module

1. Create directory structure: `modules/<Name>/{Contracts,Domain,Application,Infrastructure,Http,Jobs,Tests}`
2. Create `<Name>ServiceProvider.php`
3. Add PSR-4 entry to `composer.json`
4. Run `composer dump-autoload`
5. Add module to relevant tests in `tests/Architecture/ModuleStructureTest.php`
6. Run tests to confirm

### Adding a Dependency Rule

1. Update `ARCHITECTURE.md §9` with the new prohibition
2. Update `deptrac.yaml` if it's a dependency rule
3. Add test in `tests/Architecture/` if it's a lexical or purity rule
4. Run `composer test && composer architecture && composer analyse`
5. Document in `docs/adr/0001-modular-boundaries.md`

### Updating Forbidden Terms

Edit `docs/glossary/forbidden-core-terms.txt`:
- One term per line
- Exact match (case-insensitive in tests)
- Commit with ADR justification

## References

- `ARCHITECTURE.md §5.4` — Module anatomy
- `ARCHITECTURE.md §8`, `§9` — Dependency rules
- `docs/adr/0001-modular-boundaries.md` — ADR on modular design
- `.github/workflows/ci.yml` — CI configuration
