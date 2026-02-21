# API Platform + Symfony 7 Scaffolding (PHP 8.3)

This repository contains a Symfony 7 + PHP 8.3 scaffold with API Platform, Doctrine ORM/migrations, Twig/Form/Validator/Security, Lexik JWT auth, PHPUnit, and Docker services for PHP + Nginx + Postgres.

## Included dependencies
- API Platform (`api-platform/symfony`, `api-platform/doctrine-orm`)
- Doctrine (`doctrine/orm`, `doctrine/dbal`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle`)
- Symfony web stack (`symfony/twig-bundle`, `symfony/form`, `symfony/validator`, `symfony/security-bundle`)
- JWT auth (`lexik/jwt-authentication-bundle`)
- Testing (`phpunit/phpunit`)

## Step-by-step (per requested workflow)
1. Review API Platform Symfony setup notes:
   - <https://api-platform.com/docs/symfony/>
2. Bootstrap the official API Platform v4.1.0 distribution with the provided helper script:
   ```bash
   ./scripts/setup-api-platform-v4.1.0.sh
   ```
   If ports 80/443 are already in use:
   ```bash
   ALT_PORTS=1 ./scripts/setup-api-platform-v4.1.0.sh
   ```
3. For this repository scaffold, install and initialize:
   ```bash
   composer install
   php bin/console lexik:jwt:generate-keypair
   php bin/console doctrine:migrations:migrate
   docker compose up --build
   ```

## Runtime URLs
- API docs: `http://localhost:8080/docs` (or `https://localhost/docs` when using TLS)
- API entrypoint: `http://localhost:8080/api`
- Login endpoint: `POST /api/login_check`

## Authentication defaults
- In-memory admin user:
  - username: `admin`
  - password: `admin`
- `/api/**` routes require JWT except `/api/login_check`.
