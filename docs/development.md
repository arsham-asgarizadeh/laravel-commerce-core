# Development Guide

## Local Setup

### Prerequisites
- Docker Desktop
- Make (macOS: `brew install make`)
- Git

### First-time Setup

```bash
git clone <repo-url> laravel-commerce-core
cd laravel-commerce-core

# Copy env
cp .env.example .env

# Build PHP container (first time only — takes ~2 min)
make build

# Start all services
make up

# Install PHP dependencies inside the container
docker-compose exec app composer install

# Generate app key
make key

# Run migrations + seed data
make fresh
```

### Running Tests

Tests require MySQL. The `make fresh` command above sets up the database. Then:

```bash
make test
```

The test suite uses `RefreshDatabase` which runs inside a transaction — no truncation needed between tests.

### Running Horizon Locally

```bash
make horizon
```

Leave this running in a separate terminal. It processes jobs from all 5 queues.

---

## Adding a New Domain

### 1. Create the directory structure

```bash
mkdir -p app/Domains/YourDomain/{Models,Services,Events,Jobs,DTOs,Http/{Controllers,Requests,Resources}}
```

### 2. Create your model and migration

```bash
php artisan make:migration create_your_table_table
```

### 3. Create the domain files

Follow the existing domain conventions:
- Model with explicit `$fillable`, typed `casts()`, and declared relationships
- Service with business logic (no HTTP awareness)
- Event + Listener if the domain should react to another domain's events
- Jobs implementing `ShouldQueue` with `$tries` and `$backoff`

### 4. Register events in EventServiceProvider

```php
// app/Providers/EventServiceProvider.php
protected $listen = [
    YourEvent::class => [YourListener::class],
    ...
];
```

### 5. Add routes

```php
// routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('your-resource', YourController::class);
});
```

### 6. Register route model binding (if model is in a domain)

```php
// app/Providers/AppServiceProvider.php
Route::model('yourModel', YourModel::class);
```

---

## Code Standards

- All files use `declare(strict_types=1)`
- Services are injected via constructor DI (never `app()` inside domain code)
- Controllers never contain business logic — only delegate to services
- Always eager-load relationships (`->with(...)`) in controllers to prevent N+1
- Enums use the `HasLabels` trait for consistent API serialization
- DTO properties are `readonly` — never mutate a DTO after creation

## CI Pipeline

GitHub Actions runs three parallel jobs on every push:

1. **lint** — `vendor/bin/pint --test` (fails if formatting issues)
2. **analyse** — `vendor/bin/phpstan analyse --no-progress` (level 5)
3. **test** — `vendor/bin/pest --parallel` (with real MySQL + Redis services)

All three must pass before a PR can be merged.
