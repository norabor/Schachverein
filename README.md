# Schachverein – Mitgliederverwaltung

Member management for the chess club: member register, bank details, SEPA
mandates, families, yearly fees and payments, exports and imports. Built
from the requirements in [`requirements/`](requirements/README.md)
(REQ-001 to REQ-023).

- **Server:** [Laravel](https://laravel.com) 13, PHP 8.3+, MariaDB 10.11 (IONOS web hosting)
- **API first (REQ-017):** every function is in API v1 under `/api/v1`,
  described in OpenAPI at `/api/v1/openapi.json` and readable at `/api-docs`.
  The interface uses only this API.
- **Interface (REQ-023):** mobile first with Bootstrap 5.3 and Alpine.js,
  bundled with Vite and served from our own server (no CDN).
- **Sign-in (REQ-013):** password (at least 12 characters, mixed case, digit,
  symbol) plus a code from an authenticator app. Other programs use personal
  API tokens with the same roles.

More: [architecture and decisions](docs/architecture.md),
[going live on IONOS](docs/deployment-ionos.md).

## Local development with Podman

You need [Podman](https://podman.io/docs/installation) with `podman-compose`
(or Docker with Compose). On macOS and Windows start the Podman machine first
(`podman machine init`, `podman machine start`).

```sh
podman compose up -d --build                     # app, database, one-off asset build
podman compose logs -f app                       # wait for "Server running", then Ctrl+C
podman compose exec app php artisan migrate
podman compose exec app php artisan db:seed --class=DemoSeeder
```

Open http://localhost:8000. The demo seeder creates three accounts,
`admin@example.com`, `treasurer@example.com` and `board@example.com`, all with
the password `Demo-Passwort-2027!`. At the first sign-in each account sets up
two-factor sign-in: scan the QR code with an authenticator app. Never run the
demo seeder on the live server.

After changing files in `resources/js` or `resources/css`, rebuild the
interface with `podman compose run --rm assets`.

### On Windows: one double-click

[`start-windows.bat`](start-windows.bat) does all of the above. It fetches the
latest source from GitHub (`main`), starts the Podman machine if needed,
builds and starts the containers, builds the interface, updates the database
and opens http://localhost:8000. It needs Git for Windows and Podman. It uses
plain `podman` commands instead of `podman compose`, because on Windows compose
hands over to docker-compose, which needs a named pipe the Podman machine does
not always create. Its containers are called `schachverein-app` and
`schachverein-db`; stop them with `podman stop schachverein-app schachverein-db`.

- Inside a copy of the repository it updates that copy. On its own in any
  folder it clones the repository into a `schachverein` subfolder.
- It loads the demo data when there are no accounts yet. Later runs keep your
  data; run `start-windows.bat demo` to load the demo data again.
- It stops instead of updating when your copy has local changes.
- [`update-windows.bat`](update-windows.bat) only fetches the latest files and
  starts nothing. If your copy has local changes, it shows them and asks
  before it overwrites them; files you added yourself stay.

## Without containers

PHP 8.3 with `intl`, `pdo_mysql` (or `pdo_sqlite`) and Node.js 24:

```sh
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan club:create-admin you@example.org "Your Name"
php artisan serve
```

## Tests

```sh
php artisan test           # in-memory SQLite
vendor/bin/pint            # code style
```

GitHub Actions runs the tests against MariaDB 10.11 and builds the interface
with Node.js 24 on every pull request.
