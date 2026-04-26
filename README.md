# laravel-api-boilerplate

![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel 10](https://img.shields.io/badge/Laravel-10-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MIT License](https://img.shields.io/badge/License-MIT-111827?style=for-the-badge)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)

Production-ready Laravel REST API boilerplate with JWT authentication, role-based access control, policy-driven authorization, PostgreSQL persistence, Redis-backed list caching, and Dockerized local infrastructure.

## What This Project Solves

Starting a Laravel API from scratch usually means re-solving the same hard edges every time: stateless authentication, consistent response formatting, permission boundaries, cache invalidation, realistic test coverage, and a reproducible local environment. This repository packages those concerns into a baseline that is safe to extend and easy to explain in an interview or code review.

## Core Features

- JWT-based auth using `tymon/jwt-auth` for register, login, refresh, logout, and authenticated user lookup.
- Role-based access control with `admin`, `editor`, and `viewer` roles.
- Policy-backed authorization on `Posts` CRUD endpoints.
- Versioned API routes under `/api/v1`.
- Consistent JSON response envelope: `success`, `data`, `message`, `errors`.
- PostgreSQL migrations, factories, and seeders with realistic data.
- Redis caching for list endpoints with write-triggered cache version invalidation.
- Feature test suite covering auth, authorization, validation, and CRUD workflows.
- Docker Compose stack with PHP-FPM, nginx, PostgreSQL, and Redis.

## Architecture Decisions

### Why JWT

JWT keeps the API stateless and straightforward to consume from SPAs, mobile clients, and other backend services. It also maps well to service boundaries where session storage is unnecessary or undesirable.

### Why Redis Cache for List Endpoints

The list endpoint is the highest-leverage place to introduce caching because it is typically the most frequently hit read path. This project uses a cache-versioning strategy so writes invalidate all list variants without having to track every possible query combination individually.

### Why `/api/v1`

Versioning from day one avoids painful route churn later. It makes breaking changes explicit and allows the project to evolve without forcing every client to upgrade at once.

## Project Structure

```text
app/
  Http/
    Controllers/Api/V1/
    Middleware/
    Requests/
    Resources/
  Models/
  Policies/
  Providers/
  Services/
config/
database/
  factories/
  migrations/
  seeders/
docker/
  nginx/
  php/
routes/
tests/
```

## Setup

### Option 1: Docker-first workflow

1. Clone the repository.
2. Copy the example environment file:

```bash
cp .env.example .env
```

3. Start the full stack:

```bash
docker-compose up -d --build
```

The `app` container entrypoint will:

- install Composer dependencies if `vendor/` is missing
- generate `APP_KEY` when needed
- generate `JWT_SECRET` when needed
- wait for PostgreSQL to become healthy
- run migrations
- seed realistic sample data

The API will then be available at `http://localhost:8080`.

### Option 2: Local PHP workflow

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret --force
php artisan migrate --seed
php artisan serve
```

## Seeded Credentials

These accounts are created by `UserSeeder` for quick verification:

- `admin@example.com` / `SecurePass123!`
- `editor@example.com` / `SecurePass123!`
- `viewer@example.com` / `SecurePass123!`

## API Endpoints

| Method | Route | Auth Required | Description |
| --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | No | Register a user and attach the default `viewer` role. |
| `POST` | `/api/v1/auth/login` | No | Exchange valid credentials for a JWT access token. |
| `POST` | `/api/v1/auth/refresh` | Yes | Refresh the active JWT and return a new token payload. |
| `POST` | `/api/v1/auth/logout` | Yes | Invalidate the current JWT. |
| `GET` | `/api/v1/auth/me` | Yes | Return the authenticated user and roles. |
| `GET` | `/api/v1/health` | No | Lightweight health check for uptime probes and local smoke tests. |
| `GET` | `/api/v1/posts` | Yes | List posts visible to the current role, using Redis cache. |
| `POST` | `/api/v1/posts` | Yes (`admin`, `editor`) | Create a new post owned by the authenticated user. |
| `GET` | `/api/v1/posts/{post}` | Yes | View a single post if the policy allows visibility. |
| `PUT/PATCH` | `/api/v1/posts/{post}` | Yes (`admin`, `editor`) | Update an existing post if the policy allows it. |
| `DELETE` | `/api/v1/posts/{post}` | Yes (`admin`, `editor`) | Delete a post if the policy allows it. |

## Response Shape

Every endpoint returns the same response envelope:

```json
{
  "success": true,
  "data": {},
  "message": "Human-readable summary",
  "errors": []
}
```

Validation failures return `422` with field-level details in `errors`. Authorization failures return `403`. Authentication failures return `401`.

## Security Measures

- JWT blacklist support is enabled so logout and refresh flows invalidate old tokens.
- Auth endpoints are rate-limited with a dedicated `auth` limiter keyed by email and IP.
- Form Request classes enforce validation and return predictable error payloads.
- Policies protect resource-level authorization beyond simple role checks.
- Role middleware provides coarse endpoint protection before controller logic runs.
- Passwords are stored with Laravel hashing via the model cast.
- CORS is restricted to configured origins instead of using a wildcard.
- The API forces JSON responses to avoid mixed HTML/API error output.

## OWASP Coverage Notes

This boilerplate intentionally addresses several common API risks:

- Broken access control: reduced with middleware, policies, and authenticated guards.
- Security misconfiguration: reduced with documented env vars, CORS config, and Dockerized defaults.
- Identification and authentication failures: reduced with hashed passwords, JWT expiry, refresh flow, and throttling.
- Injection exposure: reduced with Eloquent parameter binding and request validation.
- Insufficient logging and monitoring: reduced with centralized Laravel logging and consistent API errors.

This is not a full compliance checklist, but it gives a strong production baseline instead of a demo-only skeleton.

## Running Tests

### Local

```bash
php artisan test
```

### Docker

```bash
docker-compose exec app php artisan test
```

The feature suite covers:

- registration validation and default role assignment
- login success and failure paths
- token refresh and logout invalidation
- rate limiting on auth routes
- post listing visibility rules by role
- create, update, delete, and forbidden access scenarios

## Environment Variables

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Base URL used by the application. |
| `DB_*` | PostgreSQL connection details for the primary database. |
| `REDIS_*` | Redis connection details for cache and lock handling. |
| `JWT_SECRET` | Signing secret for access tokens. |
| `JWT_TTL` | Access token lifetime in minutes. |
| `JWT_REFRESH_TTL` | Refresh window lifetime in minutes. |
| `API_RATE_LIMIT` | Global per-minute API request cap. |
| `AUTH_RATE_LIMIT` | Per-minute cap for auth endpoints. |
| `POSTS_CACHE_TTL` | Cache duration for list responses in seconds. |
| `CORS_ALLOWED_ORIGINS` | Comma-separated list of trusted front-end origins. |

## Extending This Boilerplate

- Add more resources by following the same request, policy, resource, and cache pattern used for `Posts`.
- Introduce additional roles by seeding them and updating policy logic rather than sprinkling permission checks around controllers.
- Move token claims or tenant context into JWT custom claims if multi-tenant behavior is needed later.
- Add CI on top of this repo with linting, tests, and security audit steps for a production pipeline.
