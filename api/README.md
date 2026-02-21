# API

The API will be here.

## Setup Requirements

- PHP **8.4+** is required (`"php": ">=8.4"` in `composer.json`).
- The API runtime uses `dunglas/frankenphp:1-php8.4` in `Dockerfile`, with Compose targets `frankenphp_dev` (`../compose.override.yaml`) and `frankenphp_prod` (`../compose.prod.yaml`).
- Compatibility note: Symfony and API Platform dependencies are pinned to versions compatible with PHP 8.4 in `composer.json` (for example Symfony `7.2.*` and API Platform `^4.1.0`).

Refer to the [Getting Started Guide](https://api-platform.com/docs/distribution) for more information.
