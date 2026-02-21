# API Platform + Symfony 7 Scaffolding (PHP 8.3)

This repository is scaffolded for an API Platform + Symfony 7 application with JWT auth, Doctrine ORM/migrations, Twig/Form/Validator, and Dockerized local development.

## Included dependencies
- API Platform (`api-platform/symfony` + `api-platform/doctrine-orm`)
- Doctrine (`doctrine/orm`, `doctrine/dbal`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle`)
- Symfony web stack (`twig`, `form`, `validator`, `security`)
- JWT auth (`lexik/jwt-authentication-bundle`)
- Testing (`phpunit/phpunit`)

## Setup steps (aligned with API Platform docs)
1. Install dependencies:
   ```bash
   composer install
   ```
2. Generate JWT keys:
   ```bash
   php bin/console lexik:jwt:generate-keypair
   ```
3. Run database migrations:
   ```bash
   php bin/console doctrine:migrations:migrate
   ```
4. Start services:
   ```bash
   docker compose up --build
   ```
5. Open API docs and entrypoint:
   - Docs: `http://localhost:8080/api/docs`
   - Entrypoint: `http://localhost:8080/api`

## Authentication
- Login endpoint: `POST /api/login_check`
- Protected routes: `/api/**` (JWT required)
- In-memory admin credentials:
  - username: `admin`
  - password: `admin`

## Notes about upstream bootstrap source
If your environment has outbound network access, you can also download API Platform v4.1.0 baseline source directly:
```bash
curl -L https://github.com/api-platform/api-platform/archive/refs/tags/v4.1.0.zip -o /tmp/api-platform-v4.1.0.zip
```
