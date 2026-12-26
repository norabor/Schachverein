# Schachverein – member management

Member management website for the chess club: member register, bank details,
fees and SEPA. Built with [Laravel](https://laravel.com) 13, PHP 8.3+ and
MariaDB. Hosted on IONOS.

- Requirements: [`requirements/`](requirements/README.md)
- Database design: [`docs/database.md`](docs/database.md)
- Going live on IONOS: [`docs/deployment-ionos.md`](docs/deployment-ionos.md)

## Local development with Docker

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Then open:

- the app on http://localhost:8000
- outgoing mail on http://localhost:8025 (Mailpit)

The seeder creates demo data and three accounts, `admin@example.com`,
`treasurer@example.com` and `board@example.com`, all with the password
`password`. Never run the seeder on the live server.

## Tests

```sh
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint   # code style
```

Without Docker, `php artisan test` uses an in-memory SQLite database.
GitHub Actions runs the tests against MariaDB 10.11 on every pull request.
