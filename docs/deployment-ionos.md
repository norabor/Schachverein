# Going live on IONOS

Notes for running the app on IONOS web hosting. The detailed steps follow
once release 1 is ready for a test server.

## What the plan needs

- PHP 8.3 or newer (set per domain in the IONOS control panel under
  Hosting > PHP settings)
- a MariaDB or MySQL 8 database (Hosting > Databases)
- SSH access, to run Composer and `php artisan` (most IONOS plans have it)
- an SSL certificate for the domain (included in IONOS plans)
- a cron job once a minute for `php artisan schedule:run`, used later for
  retention reminders (REQ-014)

## Setup outline

1. Create the database in the control panel and note host, name, user and
   password.
2. Connect over SSH and install Composer as IONOS describes in
   [Using Composer in IONOS web hosting](https://www.ionos.com/digitalguide/websites/web-development/using-php-composer-in-ionos-webhosting-packages/).
   On IONOS the PHP command carries its version, for example `php8.3-cli`.
3. Upload or `git clone` the code into a folder such as `~/schachverein`.
4. Run `composer install --no-dev --optimize-autoloader`.
5. Create `.env` from `.env.example` with `APP_ENV=production`,
   `APP_DEBUG=false`, the live `APP_URL`, the database values and a new key
   from `php artisan key:generate`. Store a copy of `APP_KEY` somewhere
   safe: bank details cannot be decrypted without it.
6. Run `php artisan migrate --force`. Never run the demo seeder here.
7. In the control panel, point the domain's target folder to
   `~/schachverein/public`, so that `.env` and the code are not reachable
   from the web.
8. Run `php artisan config:cache route:cache view:cache`.
