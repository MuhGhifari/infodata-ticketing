# Ticketing Kasus Engineer: local setup

Internal web app for PT. Info Solusindo Data Utama: engineer case tickets, SLA tracking with pause, per-team status flows, kanban board, configurable ticket codes, and admin settings. Laravel 13 + Blade + vanilla JS + Tailwind 4. The UI is in Indonesian.

This file is written so that a person **or an AI coding agent** can get the app running locally without guessing. Follow the steps in order. Every command runs from this `laravel/` folder.

## 1. Requirements

| Tool | Version | Why |
|---|---|---|
| PHP | **8.4** (8.3 is not enough: `composer.lock` pins packages that need 8.4, Pest 5 needs 8.4) | app and tests |
| PHP extensions | `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl` | Laravel + SQLite |
| Composer | 2.x | PHP packages |
| Node.js | 20+ (22 tested) and npm | Vite asset build |
| SQLite | bundled with PHP's `pdo_sqlite` | development database |

Check with `php -v`, `php -m`, `composer -V`, `node -v`.

**Only have PHP 8.3?** Run PHP inside Docker instead of installing 8.4:

```bash
# Any php/artisan command below becomes:
docker run --rm -it --network host -v "$PWD":/app -w /app php:8.4-cli php artisan <command>
```

The `php:8.4-cli` image already has `pdo_sqlite` and `mbstring`. You can run `composer install` on the host with `--ignore-platform-reqs` and run everything else in the container.

## 2. Install

```bash
composer install
cp .env.example .env            # skip if .env already exists
php artisan key:generate
touch database/database.sqlite  # SQLite file used by DB_CONNECTION=sqlite
npm ci
npm run build                   # writes public/build/manifest.json (needed by every page and by the tests)
```

`.env.example` is already set up for local use: `APP_ENV=local`, `DB_CONNECTION=sqlite`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`. You don't need to change anything.

### If `npm run build` fails on `fonts.bunny.net`

`vite.config.js` downloads the Plus Jakarta Sans font from fonts.bunny.net at build time. On a machine without that access (sandboxes, some offices) the build stops with `getaddrinfo ENOTFOUND fonts.bunny.net` or a proxy 403. Build without the font plugin, using a temporary config, and **don't commit it**:

```bash
sed -e '/fonts: \[/,/^            \],/d' -e '/import { bunny }/d' vite.config.js > vite.nofonts.config.js
npx vite build -c vite.nofonts.config.js
rm vite.nofonts.config.js
```

The app then uses the fallback system font. Nothing else changes.

## 3. Database and demo data

```bash
ADMIN_PASSWORD=admin12345 php artisan migrate:fresh --seed
```

- `migrate:fresh` drops every table first. Use plain `php artisan migrate --seed` if you want to keep data.
- The seeders always add the default **Admin** account (`ADMIN_USERNAME`, default `admin`), SLA policies, holidays, step templates and the ticket code format.
- When `APP_ENV=local` they also add **demo data**: 6 teams, 15 users and 40 tickets (`database/seeders/DemoSeeder.php`).
- If `ADMIN_PASSWORD` is empty, a random password is printed once in the seeder output. The Admin must change it at first login.

Demo logins (only with demo data):

| Login | Password | Role |
|---|---|---|
| `admin` | the `ADMIN_PASSWORD` you set | Admin (must change password at first login, min 10 chars, letters + numbers) |
| `rizky` | `demo123` | Lead Tim, Network |
| `fajar` | `demo123` | Engineer, Network |

Other demo users log in the same way: their first name in lowercase, with the password `demo123`.

## 4. Run

```bash
php artisan serve               # http://127.0.0.1:8000
```

For front-end work with hot reload, run `npm run dev` in a second terminal. `composer run dev` (which runs `php artisan dev`) starts the server and Vite together.

## 5. Tests

```bash
php artisan test --compact      # Pest, SQLite :memory:, needs public/build/manifest.json from step 2
vendor/bin/pint --dirty         # code style, after PHP changes
```

Expected result: every test passes (126 at the time of writing).

## 6. Quick check that it works

1. Open `/login` and log in as `fajar` / `demo123`. You should land on `/dashboard`.
2. Open `/board/NET`. You should see 5 columns: Terbuka, Dikerjakan, Menunggu Vendor, Verifikasi User, Selesai.
3. Drag a card to "Menunggu Vendor". A dialog should ask for a reason, and the SLA chip should switch to "Dijeda".
4. Open `/admin/sla` as `fajar`. You should get an Indonesian 403 page "Akses ditolak".

## 7. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| `Your lock file does not contain a compatible set of packages` or `requires php >=8.4` | PHP is older than 8.4. Use PHP 8.4 or the Docker command in section 1. |
| `Vite manifest not found at public/build/manifest.json` | Run `npm run build` (or the no-fonts build above). |
| `No application encryption key has been specified` | `.env` is missing or has no key: `cp .env.example .env && php artisan key:generate`. |
| `Database file at path [...database.sqlite] does not exist` | `touch database/database.sqlite`. |
| Login says "Terlalu banyak percobaan…" | 5 failed logins in a minute. Wait 60 seconds or run `php artisan cache:clear`. |
| Demo users missing | `APP_ENV` is not `local`. Set it in `.env` and run the seed again. |

## 8. Where things are

- `app/Actions/`: business logic (create ticket, change status and SLA pause, ticket number generation, steps, admin saves)
- `app/Support/Sla/`: SLA calculation (business hours, holidays, pause)
- `app/Policies/TicketPolicy.php`: who can do what (Admin, Lead Tim, Engineer)
- `config/ticketing.php`: business hours, the at-risk threshold (75%)
- `docs/`: implementation plan and decisions (`docs/README.md`), `docs/HANDOFF.md` for the current state
- `CLAUDE.md` / `AGENTS.md`: coding conventions for AI agents working on this code

Production uses MySQL 8 instead of SQLite. Set `DB_CONNECTION=mysql` and the `DB_*` values in `.env`. The schema is portable.
