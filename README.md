# Laravel Auth API

REST API built with Laravel 13 and Laravel Sanctum for token-based authentication, OTP password reset, and user profile management (including favourite movie IDs).

## Tech Stack

- **PHP:** ^8.3
- **Framework:** Laravel ^13.17
- **Authentication:** Laravel Sanctum ^4.0 (Bearer tokens)
- **Database:** PostgreSQL (`pgsql`)
- **Testing:** PHPUnit ^12.5

## Setup

```bash
composer run setup
```

This installs PHP and JS dependencies, copies `.env.example` to `.env` if missing, generates the app key, runs migrations, and builds frontend assets.

Alternatively, run the steps manually:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

## Environment Variables

Configure your database and mail settings in `.env` (mail is required for sending OTP emails on password reset). Key values from `.env.example`:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=auth-api
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=hello@example.com
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME="${APP_NAME}"
MAIL_ENCRYPTION=tls
```

## Running the API Server

If you are using this API with an Android project, do the following:

- **Android Emulator:** Run `php artisan serve`. Use `http://10.0.2.2:8000` in your app.
- **Physical Device (same Wi-Fi):** Run `php artisan serve --host=0.0.0.0 --port=8000`. Use `http://<your-computer-ip>:8000` in your app.

Otherwise (for the full Laravel dev stack including server, queue worker, Vite, and logs on macOS/Linux), run:

```bash
composer run dev
```

## API Endpoints

### Auth (`/api/auth`)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/api/auth/register` | No | Register a user and return a Bearer token |
| `POST` | `/api/auth/login` | No | Log in and return a Bearer token |
| `POST` | `/api/auth/logout` | Yes | Revoke the current access token |
| `GET` | `/api/auth/me` | Yes | Get the authenticated user |
| `POST` | `/api/auth/forget-password` | No | Email a 6-digit OTP (expires in 10 minutes) |
| `POST` | `/api/auth/verify-otp` | No | Verify the 6-digit OTP |
| `POST` | `/api/auth/reset-password` | No | Reset password using a verified OTP |

### Users (`/api/users`)

All `/api/users` endpoints require `auth:sanctum`.

| Method | Endpoint | Description |
| --- | --- | --- |
| `POST` | `/api/users/add-favourite-movie` | Add or remove a `movie_id` from the user's `favourite_movie_ids` and return `is_favourite` |
| `PUT` | `/api/users` | Update `name`, `email`, and/or `password` |
| `DELETE` | `/api/users` | Revoke all tokens and delete the authenticated user |

## License

MIT
