# API Platform + Symfony 7 Scaffolding (PHP 8.3)

This project is scaffolded to follow the API Platform Symfony installation baseline, with Doctrine, security, JWT auth, and web support.

## Included dependencies
- API Platform (`api-platform/symfony`)
- Doctrine ORM + Migrations
- Twig, Form, Validator
- Security + LexikJWTAuthenticationBundle
- PHPUnit

## Quick start
1. Install dependencies: `composer install`
2. Generate JWT keys: `php bin/console lexik:jwt:generate-keypair`
3. Start containers: `docker compose up --build`
4. API docs/UI: `http://localhost:8080/api/docs`
5. API entrypoint: `http://localhost:8080/api`

## Auth flow
- Login endpoint: `POST /api/login_check`
- Protected API pattern: `/api/**` (JWT required)
- In-memory admin user:
  - username: `admin`
  - password: `admin`
