# Foodie Lovers

A dark, orange-accent food ordering site for XAMPP: HTML, CSS, vanilla JavaScript, PHP 8.2, and MySQL through PDO. The public site, customer account, and staff dashboard all read and write the same database.

## Open the site

With Apache and MySQL running in XAMPP:

http://localhost/foodieLovers/

The project folder sits in `htdocs`. The root `.htaccess` sends requests into `public/`, which is the only directory the browser should reach. `AllowOverride` must allow `.htaccess` (XAMPP’s default `htdocs` directory does).

This copy is already installed. The database is `foodie_lovers`.

### This machine

| Account | Email | Password | Role |
| --- | --- | --- | --- |
| Super administrator | superadmin@foodielovers.test | FlAdmin#2026 | Full access |
| Alex Rivera | alex.rivera@foodielovers.test | Demo@12345 | Customer |
| Taylor Brooks | taylor.brooks@foodielovers.test | Demo@12345 | Customer |
| Mina Owens | mina.owens@foodielovers.test | Demo@12345 | Administrator |
| Jordan Blake | jordan.blake@foodielovers.test | Demo@12345 | Kitchen |
| Sam Patel | sam.patel@foodielovers.test | Demo@12345 | Cashier |
| Riley Chen | riley.chen@foodielovers.test | Demo@12345 | Delivery |

Change the super administrator password before this site is used anywhere except your own computer. Demo accounts exist only because installation was run with sample data.

Coupons already in the database: `SPICY20` (20% off, minimum $10), `WELCOME5` ($5 off, minimum $15), `FREESHIP` (delivery fee waived).

## Hostinger hPanel

Upload this project folder into `public_html`, or deploy the GitHub repository there. The domain’s folder stays the project root. `index.php` and the root `.htaccess` send visitors into `public/`, which is the only directory the browser should reach. Do not upload `.env`, `storage/installed.lock`, or database backups.

In hPanel, set PHP to 8.2 or newer, then create a MySQL database and user. Open `https://your-domain/install` and enter host `localhost` plus the database name, username, and password from hPanel. Set the public URL to `https://your-domain`. Leave the demo menu unchecked on a live shop. After install, the KC Pay callback is `https://your-domain/webhooks/kcpay`.

`storage/`, `storage/sessions/`, `storage/logs/`, `storage/backups/`, and `public/assets/uploads/` must be writable. If an upload or session fails, set those folders to 755 or 775 in File Manager.

## Install on a fresh machine

1. Copy `.env.example` is not required first. Open `/install`, or run the command below.
2. Create the first super administrator in that form. The installer writes `.env`, creates the database, imports `database/database.sql`, seeds roles, and optionally loads the demo menu.
3. `storage/installed.lock` plus `APP_INSTALLED=true` blocks the installer afterwards.

```bash
php bin/install.php --db-name=foodie_lovers --db-user=root --db-pass= --admin-first=Amina --admin-last=Cole --admin-email=you@example.com --admin-phone=+15550101000 --admin-password="choose-a-long-password" --seed-demo=1 --app-url=http://localhost/foodieLovers
```

To install again, drop the database (the schema file drops its own tables), delete `.env` and `storage/installed.lock`, then run the installer. That removes every order and account.

## Mail and payments

`MAIL_DRIVER=log` writes messages to `storage/logs/mail.log`. On this machine, verification and password-reset links are also shown once after the action so you can finish the flow without SMTP. Set `MAIL_DRIVER=smtp` and the host, port, username, and password in Admin → Settings (super administrator only) when a real mailbox is available.

Cash on delivery, cash on collection, and manual confirmation are on. A payment becomes paid only when a staff member with `payments.confirm` records it, or when Flutterwave’s webhook verifies the transaction. Set `FLUTTERWAVE_ENABLED`, the public key, secret, and webhook hash in settings. Point Flutterwave at:

`http://localhost/foodieLovers/webhooks/flutterwave`

## What customers can do

Browse the menu, filter and sort, open a dish, pick a size and add-ons, and watch the price update. The server quotes the price again from the database when the item is added and when the order is saved. Guests keep a session cart. Signing in merges that cart into the account. Checkout collects delivery or collection, a time slot from the opening hours, and a payment method. Each order gets a reference such as `FL261207168B86` and a tracking link.

## What staff can do

`/admin` is refused to customers. Kitchen can move orders through preparation. Cashiers can take counter orders and confirm cash. Drivers see only deliveries assigned to them. Administrators manage the catalogue, customers, promotions, and reports. Only the super administrator manages roles, the audit log, and mail or payment secrets.

Reports export to CSV from `/admin/reports`.

## Mobile API

The Android app uses a JSON API at `/api/v1`. The website still uses sessions and CSRF. `public/.htaccess` and `public/router.php` send `/api/...` to `public/api/index.php` and pass the `Authorization` header through. `Auth::setUser()` binds a bearer token for that request only, without a browser session. `abort()` returns JSON when the path starts with `/api/`.

Tokens are SHA-256 hashes in `api_tokens` (same idea as `remember_tokens`), last 30 days, and a new Android login replaces the previous Android token. Apply `database/migrations/2026_12_09_api_tokens.sql` on the live database, or let the first API request create the table.

`GET /api/v1/config` needs no token. It returns currency, delivery fees, tax, opening hours, payment methods, and order statuses from the store settings. `GET /api/v1/health` checks that the API can reach the database. Catalog routes are public. Cart, checkout, and orders need `Authorization: Bearer <token>`.

On this host:

`https://poetic-green-antelope-29.hostingersite.com/api/v1/health`

## Android app

The Flutter project is in `mobile/`. Package `com.negociokonnect.foodielovers`, version 1.0.1 (versionCode 2), targetSdk 36. It talks only to `https://poetic-green-antelope-29.hostingersite.com`. Do not change the application id after the first Play upload.

Release signing reads `mobile/android/key.properties`. That file, `*.jks`, and `*.keystore` are gitignored. Build outputs and `.dart_tool/` are ignored too.

```bash
cd mobile
flutter pub get
flutter analyze
flutter test
flutter build apk
```

## Built-in server

If Apache rewrite is unavailable:

```bash
php -S localhost:8080 -t public public/router.php
```

Use that origin in `APP_URL` so links and cookies match.

More detail is in `docs/ARCHITECTURE.md` and `docs/CHECKLIST.md`.
