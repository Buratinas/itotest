# Event Platform — Implementation Plan (Adjusted for Existing API Platform Base)

## 1) Current Baseline and Impact on Plan

The repository already includes an API Platform starter with Docker Compose and Doctrine setup.
That changes the first phase from "bootstrap Symfony" to "align and extend existing stack".

### Already available in base setup
- API Platform application scaffold in `api/`.
- Docker Compose services and local runtime wiring.
- Doctrine ORM + migrations baseline.

### Must still be added/confirmed
- JWT authentication (`lexik/jwt-authentication-bundle`) and security rules for admin endpoints.
- Domain entities required by scope (`Event`, `Registration`) and migrations.
- Public Twig pages + Symfony Form registration flow.
- CSV import console command and validation/upsert behavior.
- Tests and README runbook updates.

---

## 2) Target Scope (single codebase)

Implement all tasks in one Symfony/API Platform codebase with shared conventions:
- Validation via Symfony Validator.
- Doctrine entities/repositories/migrations.
- Consistent error handling format for API/CLI/web where applicable.

Tasks:
- **A:** Admin API (Events CRUD + JWT)
- **B:** Public website (event browsing + registration)
- **C:** Admin CLI (CSV import with upsert)

---

## 3) Tech Choices (Updated)

- **PHP**: latest feasible from current base (prefer PHP 8.3+ if compatible with existing image).
- **Symfony/API Platform**: keep current API Platform stack and conventions.
- **Authentication**: add `lexik/jwt-authentication-bundle` (not included by default in API Platform starter).
- **Persistence**: keep Doctrine + migrations in existing project structure.
- **Database**: use current Compose DB service (expected Postgres in API Platform template).
- **Templating/UI**: Twig + Symfony Forms + CSRF for public pages.

---

## 4) Domain Model Plan

### Event
Fields:
- `id`
- `externalKey` (string, unique) — used as CSV upsert key
- `name` (string, not blank)
- `date` (`\DateTimeImmutable`)
- `location` (string, not blank)
- `capacity` (int, positive)
- `createdAt` (`\DateTimeImmutable`)

### Registration
Fields:
- `id`
- `event` (ManyToOne to Event)
- `name` (string, not blank)
- `email` (valid email)
- `createdAt` (`\DateTimeImmutable`)

Indexes/constraints:
- unique index: `event.external_key`
- index: `registration.event_id`

---

## 5) Task A Plan — Admin API (CRUD + JWT)

1. Install and configure Lexik JWT bundle.
2. Generate/manage JWT keypair for local/dev and document setup.
3. Configure security firewall:
   - token route (`/api/login_check`)
   - stateless JWT auth for admin API routes
   - in-memory admin user provider (as allowed by scope)
4. Expose `Event` as API Platform resource with operations:
   - create, read item, update, delete, list
5. Ensure pagination is enabled on list endpoint.
6. Enforce role-based access for admin operations.
7. Keep validation failures in consistent JSON structure (API Platform default problem format unless project chooses custom normalizer globally).

---

## 6) Task B Plan — Public Website (Twig + Registration)

Pages:
- event list
- event detail
- registration form

Implementation:
1. Create Twig controllers/routes for public pages.
2. Build `RegistrationType` Symfony form (`name`, `email`) with CSRF.
3. Validate required fields and email format.
4. Persist `Registration` through Doctrine.

Capacity enforcement under concurrency (required):
- Handle submission in DB transaction.
- Apply pessimistic write lock on target `Event` row.
- Count current registrations for that event in the transaction.
- Reject if capacity reached; otherwise insert registration and commit.

This avoids overbooking under concurrent submissions.

---

## 7) Task C Plan — CLI CSV Import

Command:
- `php bin/console app:import:events <path>`

Behavior:
1. Validate CSV path is readable.
2. Validate required headers: `external_key,name,date,location,capacity`.
3. Parse row-by-row and validate each row:
   - missing required fields
   - invalid date/capacity types
4. Upsert by unique `external_key`:
   - existing -> update event
   - missing -> create event
5. Continue processing despite row errors.
6. Print summary counts:
   - imported
   - updated
   - skipped
   - failed
   with row-level failure reasons.

---

## 8) Testing Plan

Minimum required is one automated test; plan to add at least:
1. Functional API test for JWT-protected Event endpoint (including paginated list).
2. Test for registration capacity protection logic.

Use existing PHPUnit setup from base project.

---

## 9) README Update Plan (important change)

Since base setup exists, README should now focus on **extension steps** rather than full project bootstrap.

README sections to include:
- Start services with existing Compose setup.
- Install PHP deps and run migrations.
- Configure/generate JWT keys and admin in-memory credentials.
- How to call admin API (login + bearer token example).
- Public web URLs and registration flow.
- CSV import command usage with sample format.
- How to run tests.

---

## 10) Revised Implementation Sequence

1. Review existing API Platform config and align conventions.
2. Add JWT dependency/config (Lexik) + secure admin routes.
3. Implement Event entity and admin API operations.
4. Implement Registration entity + public pages/forms.
5. Add concurrency-safe capacity enforcement.
6. Implement CSV import command with upsert + summary.
7. Add tests.
8. Finalize README with updated setup/run instructions.

---

## Task stubs (adjusted)

:::task-stub{title="Align existing API Platform base and add JWT admin authentication"}
Use existing `api/` app and docker-compose baseline.
Install/configure lexik/jwt-authentication-bundle and in-memory admin provider.
Secure Event admin endpoints with JWT and document login/token flow in README.
:::

:::task-stub{title="Implement Event + Registration entities and migrations on existing Doctrine setup"}
Add required fields, constraints, timestamps, and `externalKey` unique upsert key.
Generate migrations for schema changes and indexes.
Preserve shared validation/error conventions already used in project.
:::

:::task-stub{title="Deliver admin CRUD API and public Twig registration pages"}
Expose Event CRUD via API Platform with pagination and admin-only access.
Build public event list/detail pages and CSRF-protected registration form.
Apply transaction + pessimistic lock capacity check to prevent overbooking.
:::

:::task-stub{title="Add resilient CSV import command with row-level error handling"}
Create `app:import:events <path>` command with header + data validation.
Upsert events by `external_key`, continue on row errors, and print import summary.
:::

:::task-stub{title="Add tests and update README for extension-oriented setup"}
Add at least one functional/unit test (prefer API auth + capacity case coverage).
Update README to reflect that Docker/Doctrine base exists and list only incremental setup/run steps.
:::
