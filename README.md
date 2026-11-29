# Developer Portfolio & Dynamic CMS

A production-ready personal portfolio and content management system built with **Laravel 13**, **Livewire 4**, **Alpine.js**, and **Tailwind CSS v4**. Content is managed in an authenticated admin area and can be published as a static site with `spatie/laravel-export`.

## Highlights

- **Public portfolio** — accessible, responsive hero, verified career metrics, skills by category, experience and education timelines, case studies, debounced project filtering/search, and a validated contact form.
- **Dynamic CMS** — policy-protected `/admin` area for projects/case studies (including image uploads), skills, experience, profile settings, and a contact inbox with a Livewire unread badge.
- **Security** — `auth` + `verified` middleware, explicit policies, CSRF, honeypot, per-IP rate limiting, queueable mail notification, and MIME-validated uploads.
- **Database** — SQLite by default for local/CI; indexes, foreign keys, JSON casts and enum-backed columns remain MySQL-compatible.
- **SEO** — per-page title/description/canonical/OpenGraph metadata, semantic landmarks, skip link, focus rings, and a generated sitemap.
- **Static export** — public routes only; admin and Livewire endpoints are excluded from the generated bundle.

## Stack

| Layer | Technology |
| --- | --- |
| Runtime | PHP 8.4+ |
| Backend | Laravel 13, Livewire 4 |
| Frontend | Tailwind CSS v4 (CSS-first `@import "tailwindcss";`), Alpine.js, Vite 7 |
| Testing | Pest 5, PHPUnit 13 |
| Style | Laravel Pint |
| Export | `spatie/laravel-export` v1.6 |

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # if it does not exist
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The seeded administrator is:

| Email | Password |
| --- | --- |
| `anis.aw0096@gmail.com` | `password` |

Sign in at `/login`, then manage content at `/admin`.

### MySQL

Set the following in `.env` before running migrations:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portfolio
DB_USERNAME=root
DB_PASSWORD=
```

All migrations use portable Laravel schema operations, so no SQLite-only SQL is required.

## Common commands

```bash
php artisan test          # Pest suite
./vendor/bin/pest          # direct Pest runner
./vendor/bin/pint          # format PHP
npm run dev                # Vite dev server
npm run build              # production assets
php artisan export         # generate static site in dist/
```

## Static export

`AppServiceProvider` configures the exporter with only public routes: `/` and every seeded/current project slug. Crawling is disabled so `/login`, `/admin/*` and `/livewire/update` are never written to the bundle. Run `npm run build` before `php artisan export` so hashed assets are present in `dist/`.

During export the public pages detect the exporter's `X-Laravel-Export` header and swap Livewire islands for Alpine-powered client-side project filtering and a `mailto:` contact fallback, so the static demo never calls `/livewire/update`. The authenticated CMS and backend forms keep using Livewire 4.

CI sets `APP_URL=https://anis096-dev.github.io` for the export job so generated canonical links, navigation and Vite asset URLs point at GitHub Pages instead of the local `http://localhost` default.

## Tests

Feature tests cover public rendering, case studies, Livewire filtering, contact validation/rate-limiting/honeypot/queued mail, admin authentication/authorization and CRUD flows. Unit tests cover models, enums and policies. The suite uses an in-memory SQLite database.

## Deployment notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, a strong `APP_KEY` and real mail credentials.
- Run a queue worker for contact notifications (`php artisan queue:work`).
- Use `php artisan config:cache && php artisan route:cache && php artisan view:cache` for Laravel hosting.
- For GitHub Pages, run the CI export job and publish the `dist` directory.

## License

MIT.
