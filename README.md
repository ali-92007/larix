# Larix

A lightweight, Laravel-inspired PHP framework focused on a small core and a familiar developer experience.

## Requirements

- PHP 8.3+
- Composer
- PDO extension and the PDO driver for your database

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
