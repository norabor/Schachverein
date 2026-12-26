# Schachverein – member management

Member management website for the chess club: member register, bank details,
fees and SEPA. Built with [Laravel](https://laravel.com) 13, PHP 8.3+ and
MariaDB. Hosted on IONOS.

- Requirements: [`requirements/`](requirements/README.md)
- Database design: [`docs/database.md`](docs/database.md)
- Going live on IONOS: [`docs/deployment-ionos.md`](docs/deployment-ionos.md)

## What release 1 does

| Page | Who | Requirements |
| --- | --- | --- |
| Members: list, search by name or number, sort, filter active or archived | all officers | REQ-003 |
| Add, edit and archive a member with all REQ-016 attributes | all officers | REQ-001, REQ-002, REQ-004, REQ-016 |
| Bank details: full for treasurer and administrator, masked IBAN for board members; every view and change logged | treasurer, administrator | REQ-005, REQ-006 |
| Import members from a CSV file | administrator | REQ-015 |
| Officer accounts: roles, disable, reset two-factor | administrator | REQ-013 |
| Audit log | administrator | REQ-006 |
| Password and two-factor sign-in | every officer for themselves | REQ-013 |

Every officer must set up two-factor sign-in with an authenticator app
(for example Google Authenticator, Microsoft Authenticator or 2FAS) before
they can open any member data. Passwords need at least 12 characters with
upper and lower case letters and a number.

### Suggesting BIC and bank name

The app suggests BIC and bank name from a German IBAN once it knows the
German bank codes. Download the bank code file ("Bankleitzahlendatei", TXT or
CSV) from the
[Bundesbank](https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen)
and load it, locally or on the server:

```sh
php artisan banks:import path/to/blz-file.txt
```

The Bundesbank publishes a new file every three months; load it again then.
Without the file everything works, BIC and bank name are just typed in.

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
dependencies, generates the application key and creates the database
tables. The `migrate --seed` step then adds the demo data.

### After a `git pull`

```sh
podman compose restart app
```

On every start the app container (see `podman/start.sh`) installs PHP
packages if `composer.lock` changed and applies new database migrations, so
a restart is enough.

**Coming from a version before release 1?** Your app container still has the
old start command, which only installed packages when `vendor/` was missing.
Recreate the container once; your data and installed packages are kept:

```sh
podman compose down
podman compose up -d
```

The PHP dependencies are kept in a Podman volume, not in the project folder,
because reading them through the Windows folder mount is very slow. Your
editor therefore sees no `vendor/` folder; run `composer install` on Windows
as well if you want code completion.

**Still slow on Windows?** Clone the repository inside the Podman machine's
Linux file system instead of `C:\` (for example with `podman machine ssh`
and `git clone` there) and run the commands from there.

Then open:

- the app on http://localhost:8000
- outgoing mail on http://localhost:8025 (Mailpit)

The seeder creates demo data and three accounts, `admin@example.com`,
`treasurer@example.com` and `board@example.com`, all with the password
`password`. Never run the seeder on the live server.

Each account asks you to set up two-factor sign-in at the first sign-in. To
try the app locally without it, set `REQUIRE_TWO_FACTOR=false` in `.env` and
run `podman compose restart app`. On the live server two-factor sign-in is
always required.

## Tests

```sh
podman compose exec app php artisan test
podman compose exec app vendor/bin/pint   # code style
```

Without containers, `php artisan test` uses an in-memory SQLite database.
GitHub Actions runs the tests against MariaDB 10.11 on every pull request.
