# API

The API will be here.

## Setup Requirements

- PHP **8.4+** is required (`"php": ">=8.4"` in `composer.json`).
- The Docker runtime for this API is based on `dunglas/frankenphp:1-php8.4` in `Dockerfile` (FrankenPHP + PHP 8.4), replacing any legacy generic PHP 8.3 guidance.
- Compatibility note: Symfony and API Platform dependencies are pinned to versions compatible with PHP 8.4 in `composer.json` (for example Symfony `7.2.*` and API Platform `^4.1.0`).

Refer to the [Getting Started Guide](https://api-platform.com/docs/distribution) for more information.
