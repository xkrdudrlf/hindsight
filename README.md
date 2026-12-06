# Hindsight

A personal self-analysis tool, built with Domain-Driven Design. Symfony on PHP 8.5, PostgreSQL 18, everything runs in Docker.

## First-time setup

1. Build the PHP image and start the database:

   ```
   docker compose build
   docker compose up -d db
   ```

2. Create the Symfony skeleton (one time only). Composer can't create a project in a folder that already has files, so it goes through a temporary folder:

   ```
   docker compose run --rm --no-deps app sh -c "composer create-project symfony/skeleton tmp --no-interaction && cp -a tmp/. . && rm -rf tmp"
   ```

3. Add the test tooling:

   ```
   docker compose run --rm --no-deps app composer require --dev phpunit/phpunit
   ```

## Everyday commands

| What | Command |
| --- | --- |
| Run tests | `docker compose run --rm --no-deps app vendor/bin/phpunit` |
| Any Composer command | `docker compose run --rm --no-deps app composer <args>` |
| Any Symfony console command | `docker compose run --rm app php bin/console <args>` |
| Web server on http://localhost:8000 | `docker compose up` |
| PostgreSQL shell | `docker compose exec db psql -U hindsight` |

## Structure

One folder per bounded context under `src/`, each split into `Domain`, `Application` and `Infrastructure`. The domain layer has no framework code.
