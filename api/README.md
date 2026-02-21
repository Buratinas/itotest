# API (Upstream Context)

This file is intentionally kept focused on API Platform upstream context/reference.

For this repository's primary developer runbook (setup, JWT, migrations, import, tests), use the root [`README.md`](../README.md).

## API Platform

Refer to the official API Platform documentation:

- Getting Started: <https://api-platform.com/docs/distribution/>
- Core docs: <https://api-platform.com/docs/>

## Runtime Notes

- PHP **8.4+** is required (`"php": ">=8.4"` in `composer.json`).
- Runtime image: `dunglas/frankenphp:1-php8.4`.
- Symfony/API Platform dependencies are pinned to versions compatible with PHP 8.4.
