# Alertify

A disaster reporting and alert system for Malaysia, built with Laravel 12, Livewire, Tailwind and Leaflet.

- **Public:** report a disaster (with photo, severity and map location) and browse reports on a filterable map.
- **Signed-in users:** alerts for reports within 10 km from the last 24 hours, and chat with an administrator.
- **Administrators:** triage reports, reply to chats, view analytics, export data.
- **REST API** for mobile clients, using Sanctum tokens.

## Setup

Requires PHP 8.2+, Composer and Node 20+.

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link   # makes uploaded photos visible
npm run build
php artisan serve
```

SQLite is the default. For MySQL, set the `DB_*` values in `.env`.

For demo data in local development, run `php artisan db:seed`. It adds sample reports and two accounts, `admin@alertify.test` and `user@alertify.test`, both with the password `password`.

### Making an administrator

Sign up through the site, then run:

```sh
php artisan account:promote you@example.com
```

### Password reset emails

By default mail is written to `storage/logs/laravel.log`. Set the `MAIL_*` values in `.env` to send real email.

## Development

```sh
composer dev      # server, queue and Vite together
php artisan test  # uses an in-memory database, never your real one
```

## API

All responses are JSON with a `success` flag. Send the token from `/api/login` as `Authorization: Bearer <token>`.

| Method | Path | Access |
| --- | --- | --- |
| POST | `/api/signup`, `/api/login` | Public |
| GET | `/api/reports/map`, `/api/reports/data`, `/api/reports/search`, `/api/reports/statistics` | Public |
| POST | `/api/reports/nearby`, `/api/check-nearby-reports` | Public |
| GET, POST | `/api/reports` | Token |
| GET | `/api/reports/{id}` | Token |
| PUT, PATCH, DELETE | `/api/reports/{id}` | Report owner or admin |
| GET | `/api/chat/messages?after_id=` | Token |
| POST | `/api/chat/send`, `/api/logout` | Token |

## Backups

`php artisan db:export` writes a full SQLite dump, password hashes included, to `storage/app/private/exports`. Never commit or share it. The export page in the admin area leaves credentials out.
