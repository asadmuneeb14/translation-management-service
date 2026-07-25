# Translation Management Service

Laravel **13** API for managing multi-locale translations with tagging, token auth, and a high-performance JSON export endpoint for frontend apps (Vue.js, React, etc.).

## Features

- Multi-locale storage (`en`, `fr`, `es`, …) — add locales without schema changes
- Context tags (`mobile`, `desktop`, `web`, …)
- CRUD + search by key, content, locale, or tags
- **JSON export** for frontend i18n loaders
- Sanctum token authentication
- Optimized queries + export caching with **write-through invalidation** (always fresh)
- `translations:seed` command for **100k+** rows
- Docker Compose setup
- OpenAPI / Swagger UI
- CDN-friendly export headers (`ETag`, `Cache-Control`)
- Unit, feature, and performance tests

## JSON export (always up to date)

`GET /api/export/{locale}` returns a flat map ready for Vue i18n:

```json
{
  "locale": "en",
  "tags": [],
  "version": 3,
  "generated_at": "2026-07-25T10:00:00+00:00",
  "translations": {
    "auth.login": "Login",
    "home.title": "Welcome"
  }
}
```

### Freshness guarantee

1. Export responses are cached for speed (`TRANSLATION_EXPORT_CACHE_TTL`).
2. Every create/update bumps a global export **version**.
3. Cache keys include that version, so after any write the next export cannot serve a stale payload.

Optional filter: `GET /api/export/en?tags=web,mobile`

## Requirements

- PHP 8.3+ with extensions: `fileinfo`, `pdo_sqlite` (or `pdo_mysql`), `mbstring`, `openssl`
- Composer 2
- Docker (optional)

> On this Windows machine, if system PHP is missing extensions, use the included `php.local.ini` (see below).

## Quick start (local)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

**Windows (extensions via local ini):**

If system PHP is missing `fileinfo` / `pdo_sqlite`, copy/enable them in `php.local.ini` (already prepared on the assessment machine) and use:

```powershell
php -c .\php.local.ini artisan migrate --seed
.\serve.bat
# or: php -c .\php.local.ini -S 127.0.0.1:8000 -t public
# tests: php -c .\php.local.ini vendor/bin/phpunit
```

> Note: `php artisan serve` can spawn workers without `-c php.local.ini`. Prefer `serve.bat` on Windows.

Default admin user (from seeder):

- Email: `admin@example.com`
- Password: `password`

## Docker

```bash
docker compose up --build
```

API: `http://localhost:8000`

## Auth

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"admin@example.com\",\"password\":\"password\",\"device_name\":\"cli\"}"
```

Use the returned token:

```bash
Authorization: Bearer {token}
```

## API endpoints

| Method | Path | Description |
|--------|------|-------------|
| POST | `/api/auth/login` | Issue token |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/translations` | Search (`key`, `content`, `locale`, `tags[]`) |
| POST | `/api/translations` | Create |
| GET | `/api/translations/{id}` | View |
| PUT/PATCH | `/api/translations/{id}` | Update |
| GET | `/api/export/{locale}` | JSON export for frontends |

Swagger UI: `http://localhost:8000/api/documentation`  
Generate docs: `php artisan l5-swagger:generate`

## Scalability seeding

```bash
php artisan translations:seed --count=100000 --chunk=1000
```

## CDN support

Set in `.env`:

```env
CDN_ENABLED=true
CDN_URL=https://cdn.example.com
CDN_CACHE_CONTROL=public, max-age=0, must-revalidate
```

Export responses then include `ETag` / `Cache-Control` so a CDN can revalidate quickly. Because `max-age=0, must-revalidate` is used with versioned ETags, edges do not serve stale translation bodies after updates. Pair with your CDN purge API on write if you choose a longer TTL.

## Design choices

| Choice | Why |
|--------|-----|
| Normalized `locales` / `tags` / `translations` + pivot | Scalable, easy to add languages/tags later |
| Repository + Service (SOLID) | Controllers stay thin; CRUD logic is swappable/testable |
| No translation/CRUD packages | Meets assessment constraint; full control over SQL |
| Sanctum personal access tokens | Simple, secure token auth for APIs |
| Versioned export cache | Sub-500ms exports **and** always-fresh data after writes |
| Indexed `(locale_id, key)` / `key` | Keeps search/export SQL selective under large datasets |
| Query builder `pluck` for export | Avoids hydrating Eloquent models for large JSON dumps |

## Project layout (key paths)

```
app/Contracts                 # Interfaces
app/Repositories              # Optimized query layer
app/Services                  # Business rules + export cache
app/Http/Controllers/Api      # Thin API controllers
app/Console/Commands          # translations:seed
routes/api.php
docker-compose.yml
```
