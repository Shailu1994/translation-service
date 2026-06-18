# Translation Management Service

A Laravel API for managing multi-locale translations with tag-based context filtering, JWT authentication, and a high-performance JSON export endpoint designed for frontend applications (Vue.js, React, etc.).

## Features

- **Multi-locale support** — Store translations for `en`, `fr`, `es`, and add new languages at runtime
- **Context tags** — Tag translations (`mobile`, `desktop`, `web`) for platform-specific content
- **Full CRUD + search** — Filter by locale, key, content, or tags
- **JSON export** — Public endpoint returning `{ key: content }` maps with CDN-friendly `ETag` / `Cache-Control` headers
- **Versioned cache invalidation** — Export always reflects the latest data after any write
- **JWT authentication** — Secured management endpoints via bearer tokens
- **Performance tooling** — Artisan command to seed 100k+ records for load testing
- **OpenAPI docs** — Swagger UI at `/api/documentation`
- **Docker** — Nginx, PHP-FPM, MySQL, and Redis via Docker Compose

## Design Decisions

### Architecture (SOLID)

| Layer | Responsibility |
|-------|----------------|
| **Controllers** | HTTP handling, request validation, response formatting |
| **Services** | Business logic, transactions, cache/version coordination |
| **Repositories** | Optimized SQL queries, data access abstraction |
| **Form Requests** | Input validation |
| **API Resources** | Consistent JSON output |

Repository interfaces are bound in `AppServiceProvider`, enabling easy mocking in tests and future storage swaps (Dependency Inversion).

### Database Schema

```
languages ──┐
            ├── translations ── translation_keys ── translation_key_tag ── tags
export_versions (per-locale version counter for cache busting)
```

- Normalized schema avoids duplication of keys across locales
- Composite unique index on `(translation_key_id, language_id)` prevents duplicate locale entries
- Indexes on `language_id`, `updated_at`, and pivot `tag_id` for fast filtered queries

### Performance Strategy

1. **Indexed queries** — Export uses a single `JOIN` + `pluck()` with no N+1 queries
2. **Versioned caching** — Export responses cached in Redis keyed by `locale + tags + version`; any CRUD bumps the locale version, invalidating stale cache instantly
3. **CDN support** — Export returns `ETag`, `Cache-Control: public, max-age=60, must-revalidate`, and `X-Export-Version`; supports `304 Not Modified`
4. **Bulk seeding** — `translations:populate` inserts in configurable chunks (default 1,000) inside transactions

### Security

- JWT bearer tokens for all management endpoints (`/api/translations`, `/api/languages`, `/api/tags`)
- Export endpoint is intentionally public (typical for frontend i18n bundles)
- Password hashing via Laravel's built-in bcrypt
- Input validation on all write endpoints

## Requirements

- PHP 8.3+
- Composer
- MySQL 8+ (or SQLite for local/testing)
- Redis (recommended for export caching)

## Quick Start (Local)

```bash
cd translation-service
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# SQLite (simplest)
touch database/database.sqlite
# Set in .env: DB_CONNECTION=sqlite

php artisan migrate --seed
php artisan serve
```

API base URL: `http://localhost:8000/api`

### Default credentials

| Email | Password |
|-------|----------|
| admin@example.com | password123 |

## Docker Setup

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan jwt:secret
docker compose exec app php artisan migrate --seed
```

API: `http://localhost:8080/api`  
Swagger UI: `http://localhost:8080/api/documentation`

## API Endpoints

### Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/auth/register` | No | Register user |
| POST | `/api/auth/login` | No | Get JWT token |
| GET | `/api/auth/me` | Yes | Current user |
| POST | `/api/auth/logout` | Yes | Invalidate token |
| POST | `/api/auth/refresh` | Yes | Refresh token |

### Translations (JWT required)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/translations` | Search/list (filters: `locale`, `key`, `content`, `tags`) |
| POST | `/api/translations` | Create or upsert translation |
| GET | `/api/translations/{id}` | View single translation |
| PUT | `/api/translations/{id}` | Update translation |
| DELETE | `/api/translations/{id}` | Delete translation |

### Languages & Tags (JWT required)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET/POST | `/api/languages` | List / add locales |
| GET/POST | `/api/tags` | List / add context tags |

### Export (Public)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/export/{locale}?tags=mobile,web` | JSON bundle for frontend |

**Example export response:**

```json
{
  "locale": "en",
  "tags": ["web"],
  "version": 3,
  "translations": {
    "welcome.message": "Welcome to our application",
    "button.submit": "Submit"
  }
}
```

**Example authenticated request:**

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password123"}' | jq -r .access_token)

curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8000/api/translations?locale=en&tags=web"
```

## Populate 100k+ Records

```bash
php artisan translations:populate --count=100000 --chunk=1000
```

This creates translation keys with content for every active locale. Use with MySQL + Redis in Docker for realistic performance testing.

## Testing

```bash
php artisan test
php artisan test --coverage
```

Tests include:

- **Unit** — Service and repository logic
- **Feature** — Full HTTP API flows, auth, CRUD, export
- **Performance** — Asserts `< 200ms` for CRUD/search and `< 500ms` for export (with seeded data)

## OpenAPI / Swagger

Generate and view docs:

```bash
php artisan l5-swagger:generate
```

Visit `/api/documentation` in the browser.

## Project Structure

```
app/
├── Console/Commands/PopulateTranslationsCommand.php
├── Http/Controllers/Api/       # Auth, Translation, Export
├── Http/Requests/              # Validation
├── Http/Resources/             # JSON transformers
├── Models/
├── OpenApi/                    # Swagger spec root
├── Repositories/               # Data access (interfaces + implementations)
└── Services/TranslationService.php
```

## Trade-offs & Notes

- **No external CRUD/translation packages** — All management logic is custom-built per requirements
- **Upsert on create** — POST `/api/translations` updates content if the key+locale pair already exists
- **Export is public** — Frontends fetch bundles without auth; management remains protected
- **Cache store** — Use Redis in production; array driver works for tests

## License

MIT
