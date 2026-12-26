# Restaurante

Credits and lunch and dinner reservations for a university restaurant. Laravel 13, PHP 8.6, Inertia 3, Vue 3, Tailwind 4 and MySQL 8.4.

## What the system does

| Who | What they can do |
|---|---|
| Customer | Reserve a day or a whole week, choosing the dish and the time; change and cancel reservations; see their balance and history; rate dishes; show their barcode at the entrance |
| Attendant | See the reservations of the day, print the kitchen sheet and serve reservations by reading the barcode |
| Administration | Everything an attendant does, plus the menu, closed days, prices and deadlines, customers, credits, team, reports and the cash of the day |

### Main rules

- **Categories:** student, employee and visitor. Each one has its own price and late fee for lunch and for dinner.
- **Credits:** the system does not receive payments. The administration adds the amount by hand and records the payment method.
- **Reservations:** the amount leaves the balance when the reservation is made. Each person can have one meal per lunch and one per dinner, from today up to 13 days ahead.
- **Deadline:** after the deadline it is still possible to reserve by paying the late fee. From then on, the customer can no longer change or cancel the reservation.
- **Refunds:** customers who cancel before the deadline get the amount back in their balance. Those who do not show up do not.
- **Cancellation by the restaurant:** the administration can cancel one reservation or a whole meal. The amount returns to the balance and the customer is notified by email.

### Importing customers from a spreadsheet

Under Customers, the administration sends a CSV file with up to 2,000 people and 2 MB. The page offers a blank template with the name, email, category and registration number columns.

- An empty category means student. Only visitors can go without a registration number.
- If any line has an error, no one is added, and the page shows what to fix.
- People already registered with the same email and registration number are skipped, so the file can be sent again.
- Each new person receives an email invitation to create a password.

### Barcode at the entrance

The code is the registration number or, for those without one, `#` followed by the customer ID. The entrance page expects a reader that works as a keyboard; it does not use a camera. The code can also be typed.

## Running locally

The environment uses Laravel Sail; only Docker is required. The first time, install the PHP dependencies with a temporary container:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer:latest composer install --ignore-platform-reqs --no-scripts
cp .env.example .env
```

Then:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail pnpm install --frozen-lockfile
./vendor/bin/sail pnpm run build
./vendor/bin/sail pnpm run prepare
```

The last command turns on the automatic Git checks. The first `up` builds the PHP image: it takes a few minutes and about 2 GB. Before building, Docker may show `authorization failed` for `sail-8.6/app`; this is only a warning, because that image exists only on your machine.

If a port is already in use, change `APP_PORT` (and the port in `APP_URL`), `VITE_PORT` or `FORWARD_DB_PORT` in `.env`. For the mailbox, add `FORWARD_MAILPIT_DASHBOARD_PORT`.

The system opens at http://localhost. When editing the pages, use `./vendor/bin/sail pnpm run dev` instead of `build`. To stop, run `./vendor/bin/sail stop`.

MySQL is available on port 3307 of the machine. The test accounts are in `database/seeders/DatabaseSeeder.php`. To try the system as if it were already in use (customers, reservations, credits and ratings from the last few weeks), run `./vendor/bin/sail artisan db:seed --class=DemoDataSeeder`. In development, emails go to a local mailbox: http://localhost:8025.

## Languages

Texts are written in English in the code and translated in `lang/pt_BR.json` and `lang/es.json`, with the English sentence as the key. Validation messages and date formats are in `lang/{en,pt_BR,es}/`. The system follows the browser language and uses English when it is neither Portuguese nor Spanish. Emails are sent in the last language the person used.

When adding a text, use `__('Text')` in PHP or `t('Text')` in the pages and add the translation to both files.

## Light and dark theme

The system follows the device theme, and the button at the top switches it. The choice is kept in a browser cookie. Each color has a light and a dark version in `resources/css/app.css`; in the pages, use those names (`bg-surface`, `text-ink`, `text-link`) instead of fixed colors such as `bg-white`.

## Rules and checks

The code rules are in [CONSTITUTION.md](CONSTITUTION.md). The commit checks the formatting of the changed files; the push runs everything:

| What it checks | Command (after `./vendor/bin/sail`) |
|---|---|
| PHP formatting | `pint` |
| PHP type errors | `php vendor/bin/phpstan analyse --memory-limit=1G` |
| Outdated syntax and dead code | `php vendor/bin/rector --dry-run` |
| Page formatting | `pnpm run format` |
| Common mistakes in the pages | `pnpm run lint` |
| Types in the pages | `pnpm run types:check` |
| Tests | `artisan test` |

The tests use `.env.testing` and a separate database called `testing`. Do not run the tests without that file: they would erase the data in the development database.

## Sending real emails

Any service that offers SMTP works.

1. In the chosen service, verify the sender domain (SPF and DKIM records).
2. In `.env`, fill in `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`. Never put the password in `.env.example`.
3. Make sure `APP_URL` is the public address of the system, because the links in the emails use it.
4. Run `./vendor/bin/sail up -d --force-recreate queue` and test:

```bash
./vendor/bin/sail artisan mail:test you@yourdomain.com
```

Emails are sent in the background, with up to 4 attempts. In production, keep `php artisan queue:work` running at all times and schedule `php artisan schedule:run` every minute for the deadline reminders. To see and resend what failed: `php artisan queue:failed` and `php artisan queue:retry all`.

## Pending

`composer.json` ignores the `PKSA-pfdn-kcbw-n4m7` advisory. Remove the exception from `config.audit.ignore` when updating `league/commonmark` to 2.11.1 or later.
