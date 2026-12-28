# Larix

A lightweight, Laravel-inspired PHP framework focused on a small core and a familiar developer experience.

[![CI](https://github.com/ali-92007/larix/actions/workflows/ci.yml/badge.svg)](https://github.com/ali-92007/larix/actions/workflows/ci.yml)

## Requirements

- PHP 8.4.1+
- Composer
- PDO extension and the PDO driver for your database

## Continuous integration

GitHub Actions runs on every push to `main`, every pull request targeting `main`,
and version tags matching `v*`. The pipeline checks the project on PHP 8.4 and
8.5 independently:

- Composer manifest and lock-file validation
- Installation from the committed `composer.lock`
- Dependency security audit
- PHP syntax validation for project source and entrypoint files

A failed check is reported against the commit or pull request in the GitHub
Actions tab. The repository does not yet have an automated PHPUnit test suite,
so a green run currently means dependency, Composer, and syntax checks passed;
it is not a guarantee of runtime behavior.

## Installation

```bash
composer install
cp .env.example .env
```

Configure your database connection in `.env`.

## Development server

```bash
php artisan serve
```

## Database migrations

Create a migration:

```bash
php artisan make:migration create_users_table
```

Run migrations:

```bash
php artisan migrate
```

Other migration commands:

```bash
php artisan migrate:status
php artisan migrate:rollback
php artisan migrate:fresh
```

## Optional Cache

Install Cache support when your application needs it:

```bash
php artisan install:cache
```

The installer adds `illuminate/cache`, publishes `config/cache.php` and
`bootstrap/cache.php`, and prepares the file-cache directory. Cache support
is loaded automatically only when installed.

Available stores:

- `file` — persistent local file cache (default)
- `database` — requires the published migration and `php artisan migrate`
- `array` — in-memory cache for the current process

Set `CACHE_STORE` in `.env` to choose a store. Clear the selected store with:

```bash
php artisan cache:clear
```

## Console commands

List available commands:

```bash
php artisan list
```

Register application-specific commands in `routes/console.php`.

## Project structure

- `app/` — application classes and console commands
- `bootstrap/` — framework bootstrapping
- `config/` — application configuration
- `database/migrations/` — application-owned migrations
- `public/` — web document root
- `routes/` — web and console routes

## Status

Larix is an early-stage project. APIs and internal structure may change.
