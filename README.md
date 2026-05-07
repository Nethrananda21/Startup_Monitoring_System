# Startup IPR Monitor

A Docker-first Laravel admin portal for government officials to monitor startup, IPR, research, and innovation activity from public sources. The backend stores raw scrape payloads and normalized records so every dashboard number can be traced to an ingestion run and source URL.

## Stack

- Laravel 13, Blade, Livewire, Tailwind CDN, Chart.js
- PostgreSQL, Redis, MinIO-compatible private document storage
- Python 3.13 Scrapling worker for public-source ingestion
- Internal token-protected ingestion API

## First Run

Docker Desktop must be running.

```powershell
Copy-Item .env.example .env
docker compose up --build
```

Open `http://localhost:8080` and sign in with:

- Email: `admin@example.gov.in`
- Password: `ChangeMe123!`

Change `ADMIN_PASSWORD` and `INTERNAL_API_TOKEN` in `.env` before using real environments.

## Scrape Real Public Data

Run the scraper profile after the app is up:

```powershell
docker compose --profile scraper run --rm scraper
```

The scraper reads active sources from Laravel, checks robots policy by default, fetches public pages with Scrapling, posts raw and normalized records to `/internal/ingestion/*`, and marks each source as succeeded, partial, or failed. It does not scrape login-only pages, OTP flows, private accounts, or CAPTCHA-protected workflows.

To run one source:

```powershell
$env:SCRAPER_SOURCES="dpiit_ogd_startups"
docker compose --profile scraper run --rm scraper
```

## Tests

```powershell
docker compose run --rm app php artisan test
docker compose run --rm scraper pytest /app/scraper/tests
```

## Key Routes

- `/` dashboard
- `/startups`
- `/ipr-records`
- `/innovation`
- `/documents`
- `/ingestion`
- `/reports`
- `/internal/ingestion/sources`
- `/internal/ingestion/runs`
- `/internal/ingestion/records`

## Source Defaults

- DPIIT recognized startups Open Government Data catalog
- Startup India public portal
- IP India public search and dashboard pages
- India Innovation Portal listing
- Optional MSME dashboard indicators

Private ministry APIs can be added as new `data_sources` rows and Scrapling adapters without changing the Laravel ingestion contract.
