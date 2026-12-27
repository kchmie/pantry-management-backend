# Pantry Management Backend

Laravel REST API for managing a household pantry.

## Prerequisites

- Docker with Linux containers and Docker Compose.

## Development

First-time setup (run once):

```sh
docker compose run --rm --build app composer run setup
```

Start the environment (first and subsequent runs):

```sh
docker compose up -d
```

Rebuild only after changing the Dockerfile or Docker image configuration.

| Service | Address |
| --- | --- |
| API | http://localhost:8000/api |
| Mailpit | http://localhost:8025 |
| PostgreSQL | `localhost:5432` |
| Redis | `localhost:6379` |
| API Documentation | http://localhost:8000/docs/api |
| OpenAPI JSON | http://localhost:8000/docs/api.json |
Run tests: `docker compose exec app php artisan test`.
Stop services: `docker compose down`.

## API Documentation

API documentation is automatically generated using Laravel Scramble.

- Interactive documentation: http://localhost:8000/docs/api
- OpenAPI specification: http://localhost:8000/docs/api.json

The documentation includes REST API, Google OAuth and CSRF endpoints.

When implementing new endpoints, add PHPDoc comments describing the operations and verify the generated documentation.

The API uses Laravel Sanctum with session-based authentication. Authentication and CSRF instructions are available on the documentation overview page.
