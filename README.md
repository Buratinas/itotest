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

## Import Command (`api/`)

For CSV imports, run the project import command from `api/`:

```bash
docker compose exec php sh -lc 'cd /app && php bin/console app:import:events <path-to-csv>'
```

Use a path visible from inside the container (for example under `/app`).

## Tests (`api/`)

Run PHPUnit:

```bash
docker compose exec php sh -lc 'cd /app && php bin/phpunit'
```
