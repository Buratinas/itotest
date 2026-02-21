# AGENTS.md

## Symfony Staff Engineer Guardrails — Codex Agents — API Platform

This repository is a **Symfony + API Platform application** built with a **minimalist, performance-first philosophy**.

The purpose of this file is to prevent architectural drift, performance regressions, and over-engineering by AI agents.

This document is the authoritative development contract.

---

## 1. Staff-Level Philosophy

Core principles:

* Symfony defaults first
* Attribute-based configuration
* Entities as primary models
* Minimal layers
* Explicit performance awareness
* Predictable code over clever abstractions

This project intentionally avoids:

* Hexagonal / Clean Architecture
* Ports & Adapters
* DTO-heavy pipelines
* Service explosion
* Overuse of Providers/Processors

Agents must always choose:

> The simplest implementation that remains correct at scale.

---

## 2. Project Structure

```text
api/src/

Entity/
Repository/
Service/
Dto/
State/
  Provider/
  Processor/
```

Rules:

* Do NOT introduce new architecture layers.
* Do NOT create Domain/Application/Infrastructure splits.
* Keep structure shallow and discoverable.

---

## 3. Attribute-First Configuration (MANDATORY)

All configuration must use PHP attributes:

* `#[ApiResource]`
* `#[ORM\Entity]`
* `#[Groups]`
* `#[Assert]`

YAML/XML resource configuration is forbidden.

Example:

```php
#[ApiResource]
#[ORM\Entity]
final class Product
{
}
```

---

## 4. Entity Guardrails (CRITICAL)

Entities are allowed to contain business logic.

Entities must:

* Remain readable
* Avoid framework coupling beyond Doctrine attributes
* Use small methods

Entities must NOT:

* Inject services
* Perform external I/O
* Contain async logic

Staff rule:

> Entities model behavior, not workflows.

---

## 5. Provider / Processor Decision Tree

Agents must follow this strict rule:

### DO NOT create Provider or Processor when:

* Default Doctrine data provider is sufficient
* CRUD operations require no orchestration
* No external system involved

### Create Provider ONLY when:

* Custom query with joins or projections
* Aggregated read model
* Performance optimization required

### Create Processor ONLY when:

* Multi-step write workflow
* External API interaction
* Messenger dispatch required
* Transaction orchestration needed

---

## 6. DTO Guardrails

DTO usage must be justified.

Allowed reasons:

* External payload mismatch
* Security isolation
* Complex validation

Forbidden patterns:

* DTO mirroring entity fields
* DTO-per-operation without reason
* Deep mapping layers

Minimalism rule:

> Entity-first. DTO only when necessary.

---

## 7. Services — Staff Rules

Services exist to:

* Contain workflows
* Prevent entity bloat
* Centralize complex logic

Anti-patterns:

* Service per entity
* Service chains (Service → Manager → Handler → Helper)
* Stateless wrapper services

Prefer:

```php
ProductService
CheckoutService
InventoryService
```

---

## 8. Doctrine Performance Guardrails (VERY IMPORTANT)

Agents MUST actively prevent:

### N+1 queries

Always consider eager loading.

### Serialization-triggered lazy loading

Avoid exposing deep relations without groups.

### Large collections without pagination

Agents SHOULD:

* Add repository query methods
* Use joins instead of loops
* Think about query count during design

---

## 9. Serialization Guardrails

Common production failure points:

* Recursive relations
* Massive nested graphs
* Lazy loading storms

Rules:

* Use Serializer Groups intentionally
* Avoid exposing entire entity graphs
* Prefer flat read models

Agents must NOT:

* Add groups blindly
* Expose relations without performance consideration

---

## 10. Controllers

Controllers are not the primary API mechanism.

Allowed only when:

* Non-resource endpoint needed
* Custom webhook endpoint
* Non-REST interaction

Default rule:

> Use ApiResource, not Controllers.

---

## 11. Messenger Guardrails

Use Messenger only when:

* Async processing required
* External APIs involved
* Heavy work exists

Do NOT use Messenger for:

* Simple database writes
* Small synchronous logic

---

## 12. Transactions & Consistency

When workflow involves:

* Orders
* Payments
* Inventory
* External APIs

Agents must consider:

* Doctrine transactions
* Idempotency
* Failure handling

---

## 13. Testing Strategy (Staff Level)

Agents must prefer:

* Unit tests for services
* Minimal functional tests

Do NOT:

* Over-test framework behavior
* Create heavy kernel tests without reason

Run tests from the `api/` directory:

```bash
php vendor/bin/phpunit
```

---

## 14. Performance Checklist (MANDATORY BEFORE NEW CODE)

Before generating code, agents must internally evaluate:

1. Will this introduce N+1 queries?
2. Does serialization load too many relations?
3. Is a Provider actually needed?
4. Can repository query solve this instead?
5. Is pagination required?

---

## 15. Environment Execution

Run commands directly on the host from the `api/` directory unless a command explicitly requires another location.

```bash
<command>
```

Docker is optional and should not be required for routine development commands.

---

## 16. Naming Conventions

Entity:

```
Product
```

Repository:

```
ProductRepository
```

Service:

```
CheckoutService
```

Processor:

```
CheckoutProcessor
```

Provider:

```
ProductProvider
```

DTO:

```
CreateOrderInput
```

---

## 17. Code Style (STRICT)

All generated code MUST follow:

### PHP-FIG PER Coding Style

[https://www.php-fig.org/per/coding-style/](https://www.php-fig.org/per/coding-style/)

Requirements:

* PHP 8.2+
* final classes by default
* constructor promotion
* readonly where appropriate
* small focused methods
* consistent formatting

Agents must produce PER-compliant code.

---

## 18. Staff Engineer Anti-Patterns (NEVER DO)

Agents must NEVER introduce:

* Hexagonal architecture layers
* Application/Domain/Infrastructure folders
* Overuse of DTOs
* Entity ↔ DTO mirror mappings
* Manager classes
* Handler classes for simple logic
* Service explosion

---

## 19. Codex Behavior Contract

Agents MUST:

* Inspect existing code first
* Generate minimal diffs
* Prefer editing existing classes
* Respect current project conventions
* Optimize for maintainability

Agents MUST NOT:

* Add new frameworks
* Modify Docker setup
* Add YAML ApiResource configs
* Introduce architectural experiments

---

## 20. Staff-Level Workflow

When adding a new feature:

1. Modify or create Entity
2. Add `#[ApiResource]`
3. Add Repository query if needed
4. Add Service only if workflow grows
5. Add Processor only for orchestration
6. Add DTO only if justified
7. Generate migration
8. Verify `/docs`
9. Evaluate performance impact

---

END OF AGENT INSTRUCTIONS
