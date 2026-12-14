# QuickStay Bangladesh

[Explore the Dhaka hotel demo](https://quickstay-bd.vercel.app) · [Automated checks](https://github.com/RafiulRifat/QuickStay/actions/workflows/quickstay.yml)

A fictional single-property hotel built with Laravel, Blade and a relational database. Use synthetic data only. The site takes no real payments and makes no real reservations.

## Walkthrough

1. Open the mobile menu or desktop navigation. Switch languages, browse galleries and compare rooms. Search by date, adults, children and room count. Check the two-week calendar and filter by budget and facilities.
2. Choose a rate, add breakfast or airport pickup and try DHAKA10. Review the BDT breakdown before confirmation. A quote does not hold inventory.
3. Check out as a guest or register. Guest receipt access is tied to the current browser session. Keep that session open until cancellation. Print a receipt or save it as PDF using the print dialog.
4. With an account, inspect your stays, change eligible dates after reviewing a new quote and simulate a deposit. Cancel an eligible reservation to release inventory. Try a wellness, dining, concierge or event request and withdraw it. Staff must process requests. Only eligible stays can generate guest reviews.
5. On a local installation, sign in with the seeded manager account. Use /booking/list for arrivals, recorded cash payments and departures. Use /operations to review tasks, room readiness, rates, staff permissions and reporting. After departure, return rooms to service through housekeeping.

**Payment boundary** — bKash, Nagad, Rocket, bank and card options are simulations, including reversals. Never enter financial credentials. Desk cash entries are internal records. There is no external settlement.

## Local setup

Use a new database and a separate environment file. Never reuse keys from repository history. The reviewed runtime was PHP 8.3 with Laravel 10.48.25. Install Composer 2, PHP extensions including mbstring, openssl, PDO MySQL, PDO SQLite, fileinfo and GD, Node and npm. MySQL remains the default local database.

```sh
git clone --no-checkout --branch codex/quickstay-bd --single-branch https://github.com/RafiulRifat/QuickStay.git
cd QuickStay
git sparse-checkout init --no-cone
git sparse-checkout set --no-cone '/*' '!/vendor/'
git checkout codex/quickstay-bd
cp .env.example .env
composer install
php artisan key:generate
npm ci
npm run build
```

Set APP_ENV=local, APP_URL and DB_* in .env to match an empty local database. Set MAIL_MAILER=log for local mail. To create the optional desk@example.test admin, set QUICKSTAY_DEMO_ADMIN_PASSWORD to a unique, locally generated password of at least 16 characters before seeding. Never commit this value. Guests can use registration.

```sh
php artisan migrate --seed
php artisan db:seed --class=GrandSuitesSeeder
php artisan serve
```

The local seed creates three sample room types and six units. GrandSuitesSeeder adds seven more categories. Sparse checkout excludes legacy tracked dependencies so Composer can restore the lockfile. Running it again skips existing types. Do not import database/sql/schema.sql alongside migrations. Use a separate migration review for legacy reservations. Overlapping legacy bookings without verified assignments conservatively block the category.

## Tests and verification

```sh
npm run build
php vendor/phpunit/phpunit/phpunit --do-not-cache-result
```

PHPUnit uses SQLite in memory. GitHub Actions restores locked dependencies on PHP 8.3 and Node 22, builds Vite assets and runs the suite. See tests/Feature/GrandTest.php for guest checkout, services, roles and reservation lifecycle coverage, and PricingTest.php for quote calculation. Repeat contention tests on the target engine before changing database providers.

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
- A new reservation is confirmed and unpaid. Cancellation releases its claims. FrontDeskController verifies the sequence of desk actions and writes desk_events. Access to departmental actions depends on staff permissions. Keep staff credentials private.
- The guest site supports English and Bangla. Some administrative screens and messages remain English. The offline page does not support offline transactions.

## Deployment and limits

Vercel runs the PHP entry point in api/index.php against Neon PostgreSQL. Keep secrets and local uploads out of the bundle. Use TLS, a fresh APP_KEY, APP_DEBUG=false, the correct APP_URL, DB_CONNECTION, DATABASE_URL and DB_SSLMODE. Rotate any credentials previously exposed in history. Back up the database before migrations and run them only from a trusted CLI. Production seeders skip local demo accounts.

Build assets, stage with vercel deploy --prod --skip-domain, check the protected build and promote it to the existing alias. Verify guest and registered checkout, date changes, cancellation, last-unit contention and service requests using fictional records. Cancel test stays. Keep the previous deployment for rollback and review schema compatibility first.

Outbound confirmations default off. HOTEL_CONFIRMATIONS requires a verified recipient, working mail transport and a separate queue worker. HOTEL_WHATSAPP accepts international digits for an optional contact link. Hosted uploads are disabled. Before commercial use, upgrade the framework, provide durable media and queue infrastructure, validate local policies and tax rules, and arrange accessibility, privacy, security and load reviews. No live payment gateway is configured.

## Original project team

MD Rafiul Siddique (full-stack lead), Mahadi Hasan Rubel (frontend) and Umme Marium Priti (backend), as credited in the original project. The Git history preserves team contributions and subsequent feature work.
