# Schachverein – member management

Member management website for the chess club: member register, bank details,
fees and SEPA. Built with [Laravel](https://laravel.com) 13, PHP 8.3+ and
MariaDB. Hosted on IONOS.

- Requirements: [`requirements/`](requirements/README.md)
- Database design: [`docs/database.md`](docs/database.md)
- Going live on IONOS: [`docs/deployment-ionos.md`](docs/deployment-ionos.md)

## Local development with Podman

You need two things:

1. [Podman](https://podman.io/docs/installation) (or Podman Desktop).
2. **podman-compose**, which `podman compose` needs to read `compose.yaml`.
   Without it, Podman stops with `Error: looking up compose provider failed`.
   Install it with one of:

   ```sh
   brew install podman-compose        # macOS
   sudo apt install podman-compose    # Debian, Ubuntu
   sudo dnf install podman-compose    # Fedora
   pip install podman-compose         # anywhere with Python
   ```

   Check it with `podman-compose --version`. If `podman compose` still can't
   find it, run `podman-compose` directly instead of `podman compose` in the
   commands below.

On macOS and Windows, start the Podman machine first with
`podman machine init` and `podman machine start`.

```sh
podman compose up -d --build
podman compose logs -f app      # wait for "Server running", then Ctrl+C
podman compose exec app php artisan migrate --seed
```

The first start takes a few minutes: it creates `.env`, installs the PHP
dependencies and generates the application key. Later starts skip these steps.

The PHP dependencies are kept in a Podman volume, not in the project folder,
because reading them through the Windows folder mount is very slow. Your
editor therefore sees no `vendor/` folder; run `composer install` on Windows
as well if you want code completion. After changing `composer.json`, run
`podman compose exec app composer install`.

**Still slow on Windows?** Clone the repository inside the Podman machine's
Linux file system instead of `C:\` (for example with `podman machine ssh`
and `git clone` there) and run the commands from there.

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
