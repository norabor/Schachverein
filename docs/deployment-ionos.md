# Going live on IONOS

## What the plan needs

- PHP 8.3 or newer with `intl` (Hosting > PHP settings)
- a MariaDB or MySQL 8 database (Hosting > Databases)
- SSH access, to run Composer and `php artisan`
- an SSL certificate for the domain
- a cron job once a minute for `php artisan schedule:run` (optional for now)

IONOS web hosting has no Node.js. Build the interface on your computer or take
it from the GitHub Actions run (`npm ci && npm run build` with Node.js 24) and
upload the folder `public/build`.

## Steps

1. Create the database and note host, name, user and password.
2. Upload or `git clone` the code into a folder such as `~/schachverein` and
   upload `public/build`.
3. `composer install --no-dev --optimize-autoloader` (on IONOS the PHP command
   carries its version, for example `php8.3-cli composer.phar install …`).
4. Create `.env` from `.env.example`: `APP_ENV=production`, `APP_DEBUG=false`,
   the live `APP_URL` (sign-in only works from this address), the database
   values, `CLUB_NAME`, and a new key from `php artisan key:generate`.
   **Keep a copy of `APP_KEY` in a safe place: IBANs and two-factor secrets
   cannot be decrypted without it.**
5. `php artisan migrate --force` and `php artisan db:seed --force` (starting fee
   rules and bank directory; safe on the live server). Never run `DemoSeeder` here.
6. Optional: `php artisan banks:import /path/to/blz.txt` with the current
   Bundesbank list.
7. `php artisan club:create-admin you@example.org "Your Name"`.
8. Point the domain's target folder to `~/schachverein/public`.
9. `php artisan config:cache route:cache view:cache`.
