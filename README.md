# CSC — Common Service Centre and Business Documentation Website

A service-oriented, lead-generation website for a company providing citizen documentation (Aadhaar, PAN, Voter ID, Ration card, railway tickets) and business registration services (GST registration/returns/corrections, shop registration, trade licence, MSME, FSSAI). Customers browse services and contact the company; requests are processed manually. Version 1.0 has no customer login or online applications.

## Technology stack

| Layer | Technology |
| --- | --- |
| Frontend | Next.js (App Router), TypeScript |
| UI | Tailwind CSS, Framer Motion |
| Backend | Laravel (PHP) REST API, modular monolith |
| Authentication | Laravel Sanctum (admin only) |
| Database | MySQL |
| API client | Browser-native Fetch API |
| VCS | Git / GitHub (single monorepo) |

Installed versions: Next.js 16.5.3, React 19.3.1, Tailwind CSS 4.3.3, Framer Motion (see `frontend/package.json`), Laravel 12 with Sanctum 4 (see `backend/composer.json`).

## Project structure

```
CSC/
├── frontend/   Next.js application (src/app, src/components, src/lib, src/types)
├── backend/    Laravel application
├── docs/       project/, architecture/, database/, api/, phases/
├── .gitignore
├── AGENTS.md   Persistent instructions for AI coding agents
└── README.md
```

## Prerequisites

- Node.js 20.9+ (tested with 24.x) and npm
- PHP 8.2+ with extensions: mbstring, openssl, pdo_mysql, tokenizer, xml, ctype, json, fileinfo, curl, bcmath, zip
- Composer 2
- MySQL 8.x
- Git

## Database setup

1. Start your local MySQL server (with XAMPP: MySQL module; this machine's XAMPP uses port 3307 and is MariaDB 10.4, which is MySQL-compatible; set `DB_PORT=3307` in `backend/.env`).
2. Create an empty database (utf8mb4):
   ```sql
   CREATE DATABASE csc_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Put your own credentials in `backend/.env` (`DB_USERNAME`, `DB_PASSWORD`). Never commit this file.
4. Run `php artisan migrate` from `backend/` (applies framework and Phase 7 business tables; use `php artisan migrate --seed` locally to load dummy content, see `docs/phases/PHASE_07_BACKEND_CORE_PUBLIC_APIS.md`).

## Backend setup

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
# edit .env: DB_USERNAME / DB_PASSWORD
php artisan migrate
```

## Frontend setup

```powershell
cd frontend
npm install
Copy-Item .env.example .env.local
```

## Environment configuration

| File | Purpose |
| --- | --- |
| `frontend/.env.local` | `NEXT_PUBLIC_API_BASE_URL=http://localhost:8000/api`, `NEXT_PUBLIC_SITE_URL=http://localhost:3000` (optional local default for canonical URLs) |
| `backend/.env` | App key, MySQL credentials, `FRONTEND_URL` (CORS), `SANCTUM_STATEFUL_DOMAINS`; production also `TRUSTED_PROXIES` and `PUBLIC_API_UNTHROTTLED_IPS` (see `.env.example`) |

Only `.env.example` files are tracked. Session and cache use files and the queue is `sync`, so the app stays light and `/api/health` does not depend on the database.

## Running the project

Use two terminals:

```powershell
# Terminal 1 — backend (http://localhost:8000)
cd backend
php artisan serve --host=localhost --port=8000

# Terminal 2 — frontend (http://localhost:3000)
cd frontend
npm run dev
```

Other frontend commands: `npm run lint`, `npm run build`.

## Testing and quality checks (Phase 11)

```powershell
cd backend;  php artisan test; vendor/bin/pint --test; composer audit
cd frontend; npm run lint; npx tsc --noEmit; npm audit
```

Site-level suites (`npm run test:quality`, `test:admin-flow`, `test:browser`) run against a started production build and API; the pre-launch audit is `php artisan app:preflight`. Full instructions, results and the security review are in `docs/phases/PHASE_11_TESTING_SECURITY_OPTIMIZATION.md`.

## Health-check endpoint

`GET http://localhost:8000/api/health`

```json
{ "status": "ok", "message": "CSC backend is running" }
```

The Phase 6 public website at `http://localhost:3000` uses centralized dummy content. The health endpoint remains available for backend liveness checks.

## Current implementation status

Technical initialization and the Phase 4 design are complete. Phase 6 public website UI is implemented with dummy/default data and awaiting owner review. Browse the catalogue, service pages, blogs, FAQs and demonstration inquiry forms at `http://localhost:3000`. The site now reads live content from the Laravel API and inquiry forms save to the database (Phase 8). Dummy business data lives only in `backend/database/seeders/data/dummy-content.json` and is loaded with `php artisan migrate --seed`. Start the backend (`php artisan serve`) before building or running the frontend.

Admin panel (Phases 9–10, `docs/phases/PHASE_10_ADMIN_MANAGEMENT_MODULES.md`; run `php artisan storage:link` once for uploaded images). Foundation (Phase 9): create an admin with `php artisan admin:create you@example.com --name="Your Name"` (password prompt), then sign in at `/admin/login`. See `docs/phases/PHASE_09_ADMIN_AUTH_AND_DASHBOARD.md`.

- [Project status](docs/project/PROJECT_STATUS.md)
- [Development roadmap](docs/project/DEVELOPMENT_ROADMAP.md)
- [Phase 4 design and decisions](docs/phases/PHASE_04_ARCHITECTURE_DATABASE_API.md)
- [System architecture](docs/architecture/SYSTEM_ARCHITECTURE.md)
- [Database schema and ERD](docs/database/DATABASE_SCHEMA.md)
- [REST API specification](docs/api/API_SPECIFICATION.md)
- [Phase 6 public UI implementation](docs/phases/PHASE_06_PUBLIC_WEBSITE_UI.md)
- [Phase 11 testing, security and optimization](docs/phases/PHASE_11_TESTING_SECURITY_OPTIMIZATION.md)
