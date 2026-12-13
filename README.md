# QuickStay Bangladesh

A single-property Laravel booking application with a guest website and a front desk. This development branch is a portfolio demo in progress. Use synthetic data only.

## What you can try

1. Select English or বাংলা, choose arrival and departure, and search for rooms. The guest search and checkout support both languages. Some account, error and staff text remains English.
2. Sign in and review a BDT quote. Checkout reserves physical rooms for the full stay. Payment is due at the hotel. **No online money is collected.** No Stripe, bKash or Nagad gateway is connected.
3. Open My reservations to see your confirmation. Unpaid confirmed stays can be cancelled before the arrival date in Asia/Dhaka.
4. As a local admin open /booking/list. Check in a guest during their stay, record the full cash amount and check out. The desk records the operator and event time. This is a manual cash record, not a payment processor.

## Local setup

Use a new database and a separate environment file. Never reuse keys from repository history. The reviewed runtime was PHP 8.3 with Laravel 10.48.25. Install Composer 2, PHP extensions including mbstring, openssl, PDO MySQL, PDO SQLite, fileinfo and GD, Node and npm. MySQL remains the default local database.

```sh
git clone --branch codex/quickstay-bd --single-branch https://github.com/RafiulRifat/QuickStay.git
cd QuickStay
cp .env.example .env
composer install
php artisan key:generate
npm ci
npm run build
```

Set APP_ENV=local, APP_URL and DB_* in .env to match an empty local database. Set MAIL_MAILER=log for local mail. To create the optional desk@example.test admin, set QUICKSTAY_DEMO_ADMIN_PASSWORD to a unique, locally generated password of at least 16 characters before seeding. Never commit this value. Guests can use registration.

```sh
php artisan migrate --seed
php artisan serve
```

The local seed creates three sample room types and six units. Running it again skips existing types. Do not import database/sql/schema.sql alongside migrations. Use a separate migration review for legacy reservations. Overlapping legacy bookings without verified assignments conservatively block the category.

## Tests and verification

```sh
npm run build
php vendor/phpunit/phpunit/phpunit --do-not-cache-result
```

PHPUnit forces SQLite in memory. The development run used the supplied vendor tree, a temporary app key and compiled Vite assets. A clean Composer restore, hosted PostgreSQL, MySQL contention, browser accessibility and live deployment still require separate verification. A passing SQLite suite does not establish parallel transaction behavior on another engine.

|Behavior|Primary evidence|
|---|---|
|Date validation, continuous units and money|tests/Feature/StayTest.php|
|Catalog and occupancy|tests/Feature/RoomSearchTest.php|
|Checkout, isolation, cancellation and retries|tests/Feature/CheckoutTest.php|
|Arrival, cash event and departure|tests/Feature/FrontDeskTest.php|
|Authentication, uploads and profile|tests/Feature/Auth, PhotoTest.php and ProfileTest.php|

## Design notes

- app/Services/Stay.php expands the half-open interval from arrival to departure. An assigned unit must be free for every occupied date. The room number and date form the primary key in unit_nights.
- BookingController locks the category, checks availability and price again, then writes the reservation, assignments and date claims in one transaction. A server-generated UUID identifies repeated confirmation requests. The authoritative total is integer paisa. Legacy amounts are retained for compatibility.
- A new reservation is confirmed and unpaid. Cancellation releases its claims. FrontDeskController verifies the sequence of desk actions and writes desk_events. This release has basic user and admin roles.
- The current branch retains the original framework and team work. Further work includes a supported Laravel release, configurable policies, desk-created reservations, housekeeping, deposit and refund records, persistent media storage, comprehensive localization and production QA.

## Deployment checklist

The target is a synthetic-data demo on Vercel with a community PHP runtime. The project configuration is in vercel.json and api/index.php. The hosted demo disables uploads and outbound mail. It uses encrypted cookie sessions, database cache and ephemeral compiled templates.

1. Verify the deployment bundle excludes all local environment files and private uploads. Generate a new APP_KEY in a secure environment. Configure APP_URL, DB_CONNECTION, DATABASE_URL and DB_SSLMODE for the hosted database. Use TLS. Never commit secrets.
2. Confirm the target database and back it up. Run reviewed migrations from a trusted environment. Do not run migrations on public requests. Production seeders deliberately skip local demo accounts and rooms. Provision synthetic inventory separately.
3. Verify assets, HTTPS, migrations, sign-in, search, a last-room race, duplicate submission, cancellation, role isolation and rollback before public use. Do not connect a commercial property or accept real payments.
4. Rotate any previously exposed secrets with the original operators. Do not treat removal from the branch as revocation.

## Original project team

MD Rafiul Siddique (full-stack lead), Mahadi Hasan Rubel (frontend) and Umme Marium Priti (backend), as credited in the original project. The Git history preserves team contributions and subsequent feature work.
