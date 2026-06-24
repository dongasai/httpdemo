# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a **Laravel 13.8** project built on **PHP 8.3+**. The project follows standard Laravel conventions and directory structure. The project does not use Vite or npm — no frontend build step is required.

## Key Commands

### Development Setup
```bash
composer setup       # Initialize project: install dependencies, generate key, run migrations
composer dev         # Start all services: PHP server, queue worker, logs viewer (pail) (concurrently)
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

### HTTP Test System
```bash
# Test proxy functionality
curl -X POST "http://127.0.0.1/api/proxy" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://httpbin.org/get","method":"GET"}'

# Query request history
curl -X GET "http://127.0.0.1/api/requests"

# View specific request
curl -X GET "http://127.0.0.1/api/requests/1"
```

## Architecture Notes

### HTTP Test System (Main Feature)
This project includes a comprehensive HTTP request proxy and testing system:

**Database Structure:**
- `http_requests` - Main request records table
- `request_headers` - Request headers table
- `request_query_params` - Query parameters table
- `request_post_data` - POST data table
- `request_files` - Uploaded files table
- `request_responses` - Response records table
- `request_errors` - Error records table

**Key Components:**
- **Controller**: `app/Http/Controllers/HttpProxyController.php`
  - `proxy()` - Main proxy method
  - `show()`, `index()`, `destroy()` - Request record query/delete
- **Models**: `app/Models/HttpRequest.php` + 6 related models
- **Routes**: `routes/api.php` (API endpoints)
  - `POST /api/proxy` - Proxy requests
  - `GET /api/requests` - List requests
  - `GET /api/requests/{id}` - Get request details
  - `DELETE /api/requests/{id}` - Delete request
- **Config**: `config/http_proxy.php` - Timeout, file size limits, SSL settings

**File Storage:**
- Uploaded files stored by date: `storage/app/http_files/{YYYY-MM-DD}/`
- UUID-based naming to avoid conflicts
- SHA256 hash for file identification

**Request Flow:**
1. Validate request (URL, method, timeout)
2. Create request record in database
3. Store request details (headers, query, post, files)
4. Execute HTTP request using Laravel HTTP Client
5. Store response data
6. Return formatted JSON response

**Usage Documentation:**
- See `docs/HTTP测试系统使用文档.md` for detailed API documentation
- See `README.md` for quick examples

### Standard Laravel Structure
This project uses the standard Laravel 13.x directory structure:
- `app/Http/Controllers/` - HTTP controllers
- `app/Models/` - Eloquent models
- `routes/web.php` - Web routes
- `routes/api.php` - API routes (HTTP test system)
- `routes/console.php` - Console commands
- `database/migrations/` - Database migrations (10 total: 3 default + 7 HTTP test)
- `tests/Unit/` and `tests/Feature/` - PHPUnit test suites

### Key Bootstrap Configuration
The application bootstrap is configured in `bootstrap/app.php`, which:
- Defines routing locations (web routes, console commands)
- Includes a health check endpoint at `/up`
- Configures middleware and exception handling
- Sets JSON rendering for API requests (`api/*` routes)

### Default Database
- Uses SQLite by default (`storage/database/database.sqlite`)
- Test environment uses in-memory SQLite (`:memory:`)
- **10 migrations total**:
  - 3 default: users, cache, jobs tables
  - 7 HTTP test system: http_requests, request_headers, request_query_params, request_post_data, request_files, request_responses, request_errors

### Frontend Stack
- Traditional **server-side rendered** project (Blade templates rendered by the backend)
- Styling via hand-written native CSS: static files in `public/css/` referenced by Blade templates, plus inline `<style>` blocks where needed
- No CDN — all assets (CSS/JS) are self-hosted locally
- No Vite, no npm build step (Vite/Tailwind config files are unused scaffolding and can be ignored)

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
6. **HTTP Test System**: Access at `http://127.0.0.1/api/proxy` - see docs for API usage
7. **File storage**: Uploaded files stored in `storage/app/http_files/{date}/` - monitor disk usage

## Available Development Tools

- **Laravel Tinker** (`php artisan tinker`) - Interactive REPL for exploring Laravel
- **Laravel Pail** (`php artisan pail`) - Real-time log viewer (included in dev command)
- **Laravel Pao** - Performance monitoring tool
- **Laravel Pint** - Code style fixer (run via `vendor/bin/pint`)
