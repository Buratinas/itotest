# itotest Runbook

This repository uses the API Platform distribution with project-specific workflows documented **here** in the root `README.md`.

For upstream API Platform context/reference documentation, see [`api/README.md`](api/README.md).

## Scope and Conventions

- All project commands below are scoped to `api/`.
- Run commands through Docker from the repository root.
- Use `docker compose exec php ...` with paths under `/app` (the mounted `api/` directory).

## Runbook map (cross-links)

To keep instructions consistent and avoid duplicated command variants, use these primary sections:

- Environment bootstrap and command convention: [Scope and Conventions](#scope-and-conventions), [Quick Start](#quick-start-api-in-api)
- Auth and secured API usage: [JWT Setup](#jwt-setup-api), [API Authentication and Route Access](#api-authentication-and-route-access-api)
- Public UI verification flow: [Public Pages](#public-pages-api), [Public Events UI](#public-events-ui-api)
- Data lifecycle and import behavior: [Migrations](#migrations-api), [Fixtures](#fixtures-api), [Import Command](#import-command-api)
- Quality gates and repeatable checks: [Code Style](#code-style-api), [Tests](#tests-api)

## Quick Start (API in `api/`)

From repository root:

```bash
docker compose up -d
```

Then run Symfony/Composer commands inside the PHP container from the project directory:

```bash
docker compose exec php sh -lc 'cd /app && composer install'
```

## JWT Setup (`api/`)

If JWT authentication is enabled in the API, generate keys from `api/` in the PHP container:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console lexik:jwt:generate-keypair'
```

If your setup uses a passphrase, provide it through environment configuration before generating keys.

## API Authentication and Route Access (`api/`)

Security is wired for JWT login and admin-only API access with this routing layout:

- `POST /api/login_check` is public and returns a JWT.
- `^/api/admin` requires `ROLE_ADMIN`.
- All API Platform CRUD routes under `/api` require `ROLE_ADMIN`.
- Public web routes such as `/` and `/docs` remain outside `^/api` and stay accessible.

In-memory admin credentials used by this setup:

- Username: `admin`
- Password: `admin-change-me`

Get a token:

```bash
curl -X POST https://localhost/api/login_check \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"admin-change-me"}'
```

Use the token against protected API routes (including API Platform CRUD endpoints):

```bash
curl https://localhost/api/events \
  -H "Authorization: Bearer <token>"
```

## Migrations (`api/`)

Create a migration:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console make:migration'
```

Run migrations:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:migrations:migrate --no-interaction'
```

## Public Pages (`api/`)

Public Symfony/Twig pages are served by the `php` service. Typical local URLs:

- Home: `https://localhost/`
- API docs: `https://localhost/docs`

If your project adds dedicated public routes, implement them under `api/src/` and `api/templates/` and access them through the same host.

## Public Events UI (`api/`)

The public event browsing and registration flow is implemented by `api/src/Controller/EventController.php` with these routes:

- `GET /events` — event listing page (`event_index`)
- `GET /events/{id}` — event detail page with registration form (`event_show`)
- `POST /events/{id}/register` — registration submission endpoint (`event_register`)

### Pagination

- The event listing supports `?page=` (example: `/events?page=2`).
- When `page` is missing or invalid, page `1` is used.
- Page size defaults to `20` events per page (from `EventController::EVENTS_PER_PAGE`).

### Registration UX and Flash Messages

`POST /events/{id}/register` handles user-visible outcomes as follows:

- **Form validation errors**: The detail page is re-rendered with form errors and a `failure` flash message: `Please fix the form errors and try again.`
- **Event already full**: If capacity is reached during registration, the detail page is re-rendered with a `failure` flash message: `Sorry, this event is already full.`
- **Successful registration**: The user gets a `success` flash message: `Registration submitted successfully.` and is redirected to `GET /events/{id}`.

### Quick Manual Verification (Browser)

1. Open `https://localhost/events` and confirm events render.
2. Open `https://localhost/events?page=2` and confirm pagination navigation works.
3. Open `https://localhost/events/{id}` for a valid numeric id and confirm event details + registration form are visible.
4. Submit an empty/invalid form to `POST /events/{id}/register` from the detail page and confirm inline errors + `Please fix the form errors and try again.` flash message.
5. Submit a valid registration and confirm redirect back to `GET /events/{id}` with `Registration submitted successfully.` flash message.
6. For a full event, submit registration and confirm `Sorry, this event is already full.` flash message and no successful redirect.

## Import Command (`api/`)

For CSV imports, run the project import command from `api/`:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console app:import:events <path-to-csv>'
```

The import natural key is `name + date + location`. Rows matching this key are updated (for example `capacity`), otherwise a new event is created.

Use a path visible from inside the container (for example under `/app`).

Sample CSV files are available under `api/docs/samples/import/`:

- `api/docs/samples/import/events-valid.csv`
- `api/docs/samples/import/events-mixed.csv`
- `api/docs/samples/import/events-reimport.csv`

Import examples with direct paths:

```bash
# Container path (recommended with docker compose exec)
docker compose exec php sh -lc 'cd /app && php bin/console app:import:events /app/docs/samples/import/events-valid.csv'

# Host path (when running from the api/ directory on host)
cd api && php bin/console app:import:events docs/samples/import/events-valid.csv

# Reimport sample to demonstrate update-by-natural-key behavior
docker compose exec php sh -lc 'cd /app && php bin/console app:import:events /app/docs/samples/import/events-reimport.csv'
```

### CSV contract

The importer requires these headers (case-insensitive, surrounding spaces ignored):

- `name`
- `date`
- `location`
- `capacity`

Header validation requires this full set to be present. If the header row is missing or required headers are missing, the import fails immediately.

### Field parsing and validation

- `date` accepts only:
  - `DATE_ATOM` (example: `2025-01-15T10:30:00+00:00`)
  - `Y-m-d H:i:s` (example: `2025-01-15 10:30:00`, interpreted in UTC)
  - `Y-m-d` (example: `2025-01-15`, interpreted in UTC)
- `capacity` must be an integer string and must be strictly greater than `0`.
  - Rejected examples: `0`, `-1`, `10.5`, `abc`.

### Special row handling (`skipped`)

Data rows are counted from the first row after headers.

- Blank rows are skipped.
- Comment rows are skipped when the first column (`name`) starts with `#`.

Both kinds of rows increase `Total rows` (processed data-row count) and increase `Skipped`.

### Sample output and counters

The command prints row-level warnings (up to 5) and summary counters:

```text
 [WARNING] Row 4: Invalid date format. Accepted formats: DATE_ATOM, Y-m-d H:i:s, Y-m-d.
 [WARNING] Row 8: Capacity must be an integer greater than 0.

 Imported: 12
 Updated: 3
 Skipped: 2
 Failed: 2
```

`Total rows` is tracked by the importer as the number of processed data rows (excluding the header row), and includes imported + updated + skipped + failed rows.

Row-level error lines follow `Row <number>: <reason>` (for example missing required field, invalid date, invalid capacity, or entity validation failures).

### Troubleshooting

- **Missing headers / wrong header names**: Ensure the CSV contains `name,date,location,capacity` (any case, extra spaces allowed around names).
- **Unreadable path**: Verify the file exists and is readable from the runtime context (inside Docker, pass a path visible inside the PHP container).
- **Invalid date**: Use one of the accepted strict formats (`DATE_ATOM`, `Y-m-d H:i:s`, `Y-m-d`).
- **Invalid capacity**: Use a positive integer greater than `0`.

## Fixtures (`api/`)

Doctrine fixtures are available for quick local seeding of baseline events and sample registrations.
The fixtures intentionally mirror the import demos for straightforward UI and CLI checks:

- `Symfony Meetup` — `<next-year>-09-15T18:30:00+00:00`, `Paris`, capacity `120`
- `API Platform Workshop` — `<next-year>-09-20T09:00:00+00:00`, `Berlin`, capacity `45`
- `Community Hackday` — `<next-year>-10-01T00:00:00+00:00`, `Remote`, capacity `300`

### Load fixtures (dev/test)

From repository root via Docker:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:fixtures:load --no-interaction'
```

For command conventions, keep using the Docker execution pattern from [Quick Start](#quick-start-api-in-api).

### Reset DB then reload fixtures

Use this when you want a clean local dataset:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:database:drop --force --if-exists'
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:database:create --if-not-exists'
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:migrations:migrate --no-interaction'
docker compose exec php sh -lc 'cd /app && php bin/console doctrine:fixtures:load --no-interaction'
```

### Fixture caveats

- `doctrine:fixtures:load` purges tables by default before loading.
- Prefer `--env=test` when targeting test workflows to avoid touching dev data.
- For repeatable tests, run migrations first and then load fixtures into the target environment.

### Fixtures vs CSV samples in local workflows

- Use **fixtures** when you need a known baseline quickly (UI pagination/registration checks, stable manual QA, repeatable local resets).
- Use **CSV import samples** (`api/docs/samples/import/`) when validating importer behavior (header validation, mixed valid/invalid rows, re-import update semantics).
- Typical flow:
  1. Reset + load fixtures for a clean baseline.
  2. Run `app:import:events` with sample CSV files to verify import outcomes without manually crafting seed data.

Natural-key alignment check:
- Fixtures and samples intentionally share the same key tuple (`name` + `date` + `location`) so `events-reimport.csv` updates existing rows instead of inserting duplicates.


## Code Style (`api/`)

Use the same container execution convention from [Quick Start](#quick-start-api-in-api).

Current status: `composer lint:cs` passes locally (0 fixable files), so `composer fix:cs` was not required.

Run PER coding style checks from the `api/` project directory:

```bash
docker compose exec php sh -lc 'cd /app && composer lint:cs'
```

Auto-fix coding style issues:

```bash
docker compose exec php sh -lc 'cd /app && composer fix:cs'
```

## Tests (`api/`)

Use the same container execution convention from [Quick Start](#quick-start-api-in-api).

Test DB setup (clean + deterministic):

```bash
docker compose exec php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec php bin/console doctrine:database:drop --env=test --force --if-exists
docker compose exec php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

Run PHPUnit:

```bash
docker compose exec php vendor/bin/phpunit
```

Run PHPUnit with coverage (requires Xdebug enabled in the container):

```bash
docker compose exec -e XDEBUG_MODE=coverage php vendor/bin/phpunit --coverage-text
```
