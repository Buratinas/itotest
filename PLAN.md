# Project Plan

## Runtime Baseline

- The API runtime baseline is **PHP 8.4+**.
- This is enforced by `"php": ">=8.4"` in `api/composer.json`.
- Docker builds should follow the current runtime image in `api/Dockerfile`, which is `dunglas/frankenphp:1-php8.4` (FrankenPHP + PHP 8.4), instead of any older generic PHP 8.3 guidance.

## Dependency Compatibility Note

- Symfony and API Platform dependencies in `api/composer.json` are pinned to versions maintained for the PHP 8.4 baseline (for example Symfony `7.2.*` and API Platform `^4.1.0`).
