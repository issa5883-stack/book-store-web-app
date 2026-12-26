<div align="center">

<img src="public/favicon.svg" alt="BooksWeb logo" width="72">

# BooksWeb

**A free digital library for reading, sharing and reviewing PDF books, in English and Arabic.**

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.4+](https://img.shields.io/badge/PHP-8.4+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![PHPUnit 12](https://img.shields.io/badge/PHPUnit-12-1F6B3A)
![License: MIT](https://img.shields.io/badge/License-MIT-1F6B3A)

[Features](#features) · [Quick start](#quick-start) · [Configuration](#configuration) · [How it works](#how-it-works) · [API](#json-api) · [Tests](#tests)

<br>

<img src="public/assets/img/screenshots/home.png" alt="Home page with the search box and the most popular books" width="900">

</div>

## About

Anyone can browse the library. Members read and download books, rate them, comment on them and submit their own. An administrator reviews every submission before it goes public.

The whole interface works in English and Arabic, with a full right-to-left layout for Arabic.

<div align="center">
<img src="public/assets/img/screenshots/book-details.png" alt="Book page with cover, rating, download and read buttons, and details" width="900">
</div>

## Features

| Visitors | Members | Administrators |
|---|---|---|
| Browse popular, latest and community books | Read books online or download the PDF | Dashboard with library statistics |
| Search by title or author | Rate books from 1 to 5 stars | Approve requests, or reject them with a reason |
| Filter by category and source, and sort | Write, edit and delete their own comments | Add, edit and delete library books |
| See ratings, comments and top members | Submit books and follow their status | Manage categories and users, and moderate comments |
| Switch between English and Arabic | Sign in with a password or Google | Rank members by activity |

Members also receive an email the first time they sign in.

## Tech stack

- **Backend:** PHP 8.4, Laravel 13, Laravel Socialite for Google sign-in
- **Database:** MySQL, also used for sessions, cache and the queue
- **Frontend:** Blade components and plain CSS in `public/css/app.css`, with no build step
- **Quality:** PHPUnit 12 and Laravel Pint

## Quick start

You need **PHP 8.4.1 or newer** (with `pdo_mysql`, `mbstring`, `openssl` and `fileinfo`), **Composer 2** and **MySQL 8**. Node.js is not required.

**1. Get the code and install the packages**

```bash
git clone https://github.com/issa5883-stack/book-store-web-app.git booksweb
cd booksweb
composer install
```

**2. Create your environment file**

```bash
cp .env.example .env
php artisan key:generate
```

**3. Create a MySQL database named `booksweb`**, then set `DB_USERNAME` and `DB_PASSWORD` in `.env`.

**4. Prepare the data and start the site**

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Open <http://localhost:8000>.

To fill the books with sample ratings and comments, also run:

```bash
php artisan db:seed --class=DemoReviewsSeeder
```

### Demo accounts

| Role | Sign-in page | Email | Password |
|---|---|---|---|
| Administrator | `/admin/login` | `admin@example.com` | `Admin@12345` |
| Member | `/login` | `user@example.com` | `User@12345` |

> [!WARNING]
> These accounts are for local development. Change or remove them before you deploy.

## Configuration

All settings live in `.env`, which Git ignores. Keep passwords and keys there, and never put real values in `.env.example`.

### Google sign-in (optional)

1. Create an OAuth client of type *Web application* in the [Google Cloud Console](https://console.cloud.google.com/apis/credentials).
2. Add `http://localhost:8000/auth/google/callback` as an authorized redirect URI.
3. Fill in `.env`:

   ```env
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   ```

`APP_URL` must match the address you open in the browser, because the redirect address is built from it.

### Email

By default, emails are written to `storage/logs/laravel.log`. To send real ones, set `MAIL_MAILER=smtp` and the other `MAIL_*` values.

### Before you deploy

- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Set `APP_URL` to the real address, and add its callback URL to the Google client.
- Replace the demo accounts.

## How it works

```mermaid
flowchart LR
    A[Member submits a book] --> B(Pending)
    B -->|Admin approves| C(Approved and public)
    B -->|Admin rejects| D(Rejected with a reason)
    D -->|Member edits| B
    E[Admin adds a book] --> C
```

- Only approved books are visible to the public.
- Members can edit or delete a request until it is approved.
- PDFs can be up to 50 MB and covers up to 4 MB. Both are stored under `storage/app/public`.
- Members and administrators have separate tables and separate sign-in pages.

## Project structure

```
app/
├── Http/Controllers/        Public pages, accounts, ratings and comments
│   ├── Admin/               Admin area
│   └── Api/                 JSON API
├── Http/Requests/           Validation rules
├── Listeners/, Mail/        Login tracking and the first sign-in email
├── Models/                  Book, Category, User, Admin, Rating, Comment, …
└── Policies/                Who may change a comment
database/                    Migrations, factories and seeders
lang/                        English and Arabic translations
public/css/app.css           Site styles
resources/views/             Blade pages, layouts and components
routes/                      web.php and api.php
tests/Feature/               Feature tests
```

## JSON API

The API serves the site's own pages. It uses the website session and CSRF protection, not tokens.

| Method | Endpoint | Access |
|---|---|---|
| `GET` | `/api/v1/books/{book}/rating` | Public |
| `PUT` | `/api/v1/books/{book}/rating` | Members |
| `GET` | `/api/v1/books/{book}/comments` | Public |
| `POST` | `/api/v1/books/{book}/comments` | Members |
| `PATCH`, `DELETE` | `/api/v1/comments/{comment}` | Comment author |
| `GET` | `/api/v1/admin/statistics` | Administrators |
| `GET` | `/api/v1/admin/leaderboard` | Administrators |

For every route in the project, run `php artisan route:list --except-vendor`.

## Translations

Write interface text in English inside `__('...')`, then add the Arabic version to `lang/ar.json`. Languages and their text direction are defined under `supported_locales` in `config/app.php`.

## Tests

Tests use an in-memory SQLite database, so your MySQL data is never touched. They need the `pdo_sqlite` extension.

```bash
php artisan test --compact
```

Format the PHP code with:

```bash
vendor/bin/pint
```

## License

Released under the [MIT license](https://opensource.org/licenses/MIT).
