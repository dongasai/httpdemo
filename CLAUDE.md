# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a **Laravel 13.8** project built on **PHP 8.3+**, using modern frontend tooling (Vite 8.0 + Tailwind CSS 4.0). The project follows standard Laravel conventions and directory structure.

## Key Commands

### Development Setup
```bash
composer setup       # Initialize project: install dependencies, generate key, run migrations, build frontend
composer dev         # Start all services: PHP server, queue worker, logs viewer (pail), and Vite (concurrently)
```

### Testing
```bash
composer test              # Run all tests (clears config cache first)
php artisan test           # Alternative: run PHPUnit tests directly
php artisan test --filter=TestMethodName  # Run specific test method
php artisan test tests/Feature/ExampleTest.php  # Run specific test file
```

### Code Quality
```bash
vendor/bin/pint           # Run Laravel Pint (PHP code style fixer)
vendor/bin/pint --test    # Check code style without modifying files
```

### Database Operations
```bash
php artisan migrate                    # Run migrations
php artisan migrate:fresh              # Reset database and run all migrations
php artisan db:seed                    # Run database seeders
php artisan migrate:fresh --seed       # Reset and seed database
```

### Cache & Config
```bash
php artisan config:clear    # Clear config cache
php artisan cache:clear     # Clear application cache
php artisan route:clear     # Clear route cache
php artisan view:clear      # Clear view cache
php artisan optimize:clear  # Clear all caches
```

## Architecture Notes

### Standard Laravel Structure
This project uses the standard Laravel 13.x directory structure:
- `app/Http/Controllers/` - HTTP controllers
- `app/Models/` - Eloquent models
- `routes/web.php` - Web routes
- `routes/console.php` - Console commands
- `database/migrations/` - Database migrations
- `tests/Unit/` and `tests/Feature/` - PHPUnit test suites

### Key Bootstrap Configuration
The application bootstrap is configured in `bootstrap/app.php`, which:
- Defines routing locations (web routes, console commands)
- Includes a health check endpoint at `/up`
- Configures middleware and exception handling
- Sets JSON rendering for API requests (`api/*` routes)

### Default Database
- Uses SQLite by default (`database/database.sqlite`)
- Test environment uses in-memory SQLite (`:memory:`)
- Three default migrations: users, cache, jobs tables

### Frontend Build Stack
- **Vite 8.0** for frontend asset compilation
- **Tailwind CSS 4.0** for styling
- Entry points: `resources/css/app.css` and `resources/js/app.js`
- Build command: `npm run build` (production) or `npm run dev` (development with HMR)

## Laravel Boost (Optional AI Enhancement)

This project can be enhanced with [Laravel Boost](https://laravel.com/docs/ai) for better AI coding agent integration:

```bash
composer require laravel/boost --dev
php artisan boost:install
```

Boost provides 15+ tools and skills specifically designed to help AI agents (like Claude Code) build Laravel applications following best practices.



## Testing Configuration

- PHPUnit 12.5.12 as testing framework
- Two test suites: Unit and Feature
- Test environment automatically configured in `phpunit.xml`:
  - Uses in-memory SQLite database
  - Array cache and session drivers
  - Sync queue connection
  - Disabled external services (Pulse, Telescope, Nightwatch)

## Development Workflow Tips

1. **Starting development**: Run `composer dev` to start all services concurrently with colored output
2. **Running tests**: Use `composer test` to ensure config cache is cleared before testing
3. **Database changes**: Always create migrations for schema modifications; never edit existing migration files after they've been run
4. **Code style**: Use Laravel Pint to maintain consistent PHP code style before committing
5. **Environment config**: `.env` file is auto-created from `.env.example` during setup if missing

## Available Development Tools

- **Laravel Tinker** (`php artisan tinker`) - Interactive REPL for exploring Laravel
- **Laravel Pail** (`php artisan pail`) - Real-time log viewer (included in dev command)
- **Laravel Pao** - Performance monitoring tool
- **Laravel Pint** - Code style fixer (run via `vendor/bin/pint`)