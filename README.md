# Schachverein – member management

Member management website for the chess club: member register, bank details,
fees and SEPA. Built with [Laravel](https://laravel.com) 13, PHP 8.3+ and
MariaDB. Hosted on IONOS.

- Requirements: [`requirements/`](requirements/README.md)
- Database design: [`docs/database.md`](docs/database.md)
- Going live on IONOS: [`docs/deployment-ionos.md`](docs/deployment-ionos.md)

## Local development with Podman

You need [Podman](https://podman.io/docs/installation) (or Podman Desktop)
and a compose provider: either `podman-compose` (`pip install podman-compose`)
or `docker-compose`, which `podman compose` calls for you. On macOS and
Windows, start the Podman machine first with `podman machine init` and
`podman machine start`.

```sh
cp .env.example .env
podman compose up -d --build
podman compose exec app composer install
podman compose exec app php artisan key:generate
podman compose exec app php artisan migrate --seed
```

Then open:

- the app on http://localhost:8000
- outgoing mail on http://localhost:8025 (Mailpit)

The seeder creates demo data and three accounts, `admin@example.com`,
`treasurer@example.com` and `board@example.com`, all with the password
`password`. Never run the seeder on the live server.

## Tests

```sh
podman compose exec app php artisan test
podman compose exec app vendor/bin/pint   # code style
```

Without containers, `php artisan test` uses an in-memory SQLite database.
GitHub Actions runs the tests against MariaDB 10.11 on every pull request.
