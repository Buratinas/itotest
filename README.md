# Symfony 7 Scaffolding (PHP 8.3)

## Included dependencies
- API Platform
- Doctrine ORM + Migrations
- Twig, Form, Validator
- Security + LexikJWTAuthenticationBundle
- PHPUnit

## Quick start
1. Install dependencies: `composer install`
2. Generate JWT keys:
   `php bin/console lexik:jwt:generate-keypair`
3. Start containers: `docker compose up --build`
4. App URL: `http://localhost:8080`

## Auth flow
- Login endpoint: `POST /api/login_check`
- Protected API pattern: `/api/**` (JWT required)
- In-memory admin user:
  - username: `admin`
  - password: `admin`
