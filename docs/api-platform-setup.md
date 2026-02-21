# API Platform Setup Reference

## Official setup notes checked
- API Platform Symfony docs: <https://api-platform.com/docs/symfony/>
- Distribution archive requested by version:
  - Zip: <https://github.com/api-platform/api-platform/archive/refs/tags/v4.1.0.zip>
  - Tarball used by setup script: <https://github.com/api-platform/api-platform/archive/refs/tags/v4.1.0.tar.gz>

## Setup helper script
Use the repository script:

```bash
./scripts/setup-api-platform-v4.1.0.sh
```

With alternative local ports:

```bash
ALT_PORTS=1 ./scripts/setup-api-platform-v4.1.0.sh
```

The script performs the documented flow:
1. Check prerequisites (`curl`, `tar`, `docker`, `docker compose`).
2. Download API Platform `v4.1.0` archive.
3. Extract to a target directory.
4. Run `docker compose build --no-cache`.
5. Run `docker compose up --wait` (or ALT port variant).

## Project conventions retained from initial requirements
- Doctrine ORM + migrations are configured and use `DATABASE_URL`.
- Security keeps an in-memory admin provider and JWT protection for `/api` routes.
- API, web, and CLI defaults are centralized under `config/packages` and `config/services.yaml`.
