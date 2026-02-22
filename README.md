# itotest Runbook

This repository uses the API Platform distribution with project-specific workflows documented **here** in the root `README.md`.

For upstream API Platform context/reference documentation, see [`api/README.md`](api/README.md).

## Scope and Conventions

- All project commands below are scoped to `api/`.
- Run commands through Docker from the repository root.
- Use `docker compose exec php ...` with paths under `/app` (the mounted `api/` directory).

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


## Code Style (`api/`)

Run PER coding style checks from the `api/` project directory:

```bash
docker compose exec php sh -lc 'cd /app && composer lint:cs'
```

Auto-fix coding style issues:

```bash
docker compose exec php sh -lc 'cd /app && composer fix:cs'
```

## Tests (`api/`)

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
