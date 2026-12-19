# Project Status

_Last updated: 2026-12-20_

## Current phase status
- Technical foundation (project initialization): **complete** (database connection verified).
- Phase 1 (BRD): **approved and complete** on 2026-12-19 with dummy/default data. See `docs/phases/PHASE_01_BRD.md`.
- Phase 2 (FRD): **approved and complete** on 2026-12-19 with dummy/default data. See `docs/phases/PHASE_02_FRD.md`.
- Phase 3 (UI/UX): **approved and complete** on 2026-12-19 with dummy/default data. See `docs/phases/PHASE_03_UI_UX.md` and the illustrative HTML previews.
- Phase 4 (architecture/database/API design): **complete; accepted as the implementation baseline** by the owner's instruction to proceed to Phase 6. See `docs/phases/PHASE_04_ARCHITECTURE_DATABASE_API.md`, `docs/architecture/SYSTEM_ARCHITECTURE.md`, `docs/database/DATABASE_SCHEMA.md` and `docs/api/API_SPECIFICATION.md`.
- Phase 5 (initialization and environment): **complete**. The foundation was reviewed against the Phase 4 design; business migrations and APIs remain assigned to Phases 7–8.
- Phase 6 (public website UI): **implemented with dummy data; awaiting owner review**. See `docs/phases/PHASE_06_PUBLIC_WEBSITE_UI.md`.
- Phase 7 (backend core modules and public APIs): **approved by the owner on 2026-12-20**. See `docs/phases/PHASE_07_BACKEND_CORE_PUBLIC_APIS.md`.
- Phase 8 (inquiry system and complete frontend integration): **approved by the owner on 2026-12-20**. See `docs/phases/PHASE_08_INQUIRY_SYSTEM_AND_INTEGRATION.md`. Delivers Milestone 1 scope.
- Phase 9 (admin authentication and dashboard foundation): **approved by the owner**. See `docs/phases/PHASE_09_ADMIN_AUTH_AND_DASHBOARD.md`.
- Phase 10 (admin management modules): **approved by the owner**. Milestone 2 (functional custom admin panel) reached. See `docs/phases/PHASE_10_ADMIN_MANAGEMENT_MODULES.md`.
- Phases 11–12: not started.

## Completed technical setup
- Monorepo at project root with a single Git repository (no commits made yet).
- Frontend: Next.js 16.5.3 App Router, TypeScript, Tailwind CSS 4, Framer Motion, ESLint, `src/` directory, `@/*` alias. Phase 6 replaces the temporary homepage with the public website. `src/lib/api.ts` remains available for future integration.
- Backend: Laravel 12, Sanctum installed with `statefulApi()` for future SPA admin auth, CORS restricted to `FRONTEND_URL`, JSON error responses for `/api/*`, daily logging, MySQL configured via env (`csc_db`).
- `GET /api/health` returns `{"status":"ok","message":"CSC backend is running"}`.
- Documentation and AGENTS.md created.

## Phase 4 deliverables
- Modular-monolith architecture, frontend routes and module ownership, rendering/integration strategy, admin and public security boundaries, and operational assumptions documented.
- Database schema and ERD for catalogue, content/media, settings, SEO redirects, inquiry records and eventual staff notes; framework-table reuse and phase-specific migration order documented.
- REST endpoint and data contracts for public content/inquiries, admin authentication, dashboard, content management and inquiry management, including validation, visibility, errors and retry rules.
- Phase 4 is documentation only. Implementation of business migrations, APIs and UI remains in its respective roadmap phases.

## Phase 6 deliverables
- Public homepage, service listings/search, five categories and 13 service detail pages, About, Contact, blog with three posts, FAQs, three legal pages, custom loading/error/404 states, sitemap and robots metadata.
- Responsive Prachaar layout, shared cards, pricing, FAQ accordions, sticky navigation, mobile actions and Framer Motion section reveals.
- Central typed dummy catalogue (originally `frontend/src/data/dummy/fixtures.json`, since moved to the backend seeder data, `src/types/content.ts`, `src/lib/content.ts`). Contact actions are disabled for placeholder destinations. (Superseded in Phase 8: the forms now submit to the API.)
- Frontend ESLint, production build/TypeScript, HTTP smoke checks on 32 URLs and browser checks of forms, search, filters, pagination, navigation and responsive pages passed. See Phase 6 document for verification details.

## Phase 7 deliverables
- 12 business migrations with database-level CHECK/FK integrity, Eloquent models, factories, public resources/requests/controllers, and 11 public read endpoints (settings, categories, services, FAQs, blogs, legal pages, sitemap, redirects) per the Phase 4 contract.
- Slug/redirect integrity service for future admin use, production-safe baseline seeder and local-only dummy importer (same fixtures as Phase 6), throttling, cache headers/ETag, generic JSON errors.
- 55 tests pass on MariaDB (47 + 8 constraint tests skipped on SQLite); API output matches the Phase 6 fixtures. Frontend is not yet wired to the API (Phase 8).

## Phase 8 deliverables
- `inquiries` table and `POST /api/inquiries` (idempotent tokens, conflict/race handling, privacy-policy versioning, honeypot, throttling, identity-number rejection, no PII in responses).
- Frontend fully wired to the API (cached reads, redirects, API sitemap); all three inquiry forms persist records and handle every error state.
- 79 backend tests (MariaDB), frontend lint/type/build, and real-browser form checks passed. Dummy data now lives only in `backend/database/seeders/data/dummy-content.json`.

## Phase 9 deliverables
- `users.is_admin`, `admin:create` / `admin:reset-password` / `admin:revoke` commands (hidden password prompt, no seeded credentials), Sanctum session login/logout/me/password endpoints, admin authorization middleware, throttles, private no-store responses, dashboard API.
- Frontend `/admin/login`, dashboard shell with summary cards and latest inquiries, account page with password change, session gating and expiry handling.
- 108 backend tests (MariaDB), ESLint/build, and a 20-step real-browser admin walkthrough passed.

## Phase 10 deliverables
- Admin APIs and screens for categories, services (pricing, steps, documents, related services), FAQs, blog posts, legal pages, website settings, media library and inquiry handling (status workflow, internal notes); `inquiry_notes` table.
- 157 backend tests (MariaDB), ESLint/tsc/build clean, and a real-browser walkthrough of all modules passed.

## Pending requirements
- Phase 11 (testing, security and performance review) awaits the owner's instruction. Run `php artisan storage:link` once per environment for uploaded images.
- Owner review and approval of the Phase 6 public UI.
- Real business data and production decisions listed under "Business content and launch details to supply" in PROJECT_CONTEXT.md. These do not block the approved dummy/default development scope.

## Known issues / notes
- Local database is XAMPP MariaDB 10.4.32 on port 3307 (root, no password, local only), not MySQL proper; production should use MySQL 8.x and a dedicated DB user. `php artisan db:show` errors on MariaDB (performance_schema); use the mysql client instead.
- `APP_DEBUG=true` in local env makes API errors include stack traces; must be `false` in production.
- Public endpoints are stateless (no cookies). Admin endpoints use Sanctum session cookies; production cookie scope settings are listed in the Phase 9 document.
- Next.js scaffold enables `cacheComponents` and `partialPrefetching` in `next.config.ts`; kept as generated.
- Framework migrations and the Phase 7 business tables are applied to `csc_db`, seeded with the dummy catalogue (`php artisan migrate --seed`). Inquiry/notes tables and `users.is_admin` arrive in Phases 8–10.
- The current website and HTML preview contain dummy business data. Contact actions still require real contact data.
- Phase 4 documentation checks passed for Markdown links, code fences and JSON examples. Implementation and database constraint/API behavior tests are pending Phases 7–11.
- The custom not-found UI works; Next.js can return HTTP 200 on the first streamed request for an unknown dynamic route. Review HTTP status handling during integrated routing and SEO QA.

## Next approved action
Phases 1–10 are approved (Milestone 2 reached). Phase 11 (testing, security and performance review) starts only on the owner's instruction.

## Standing decisions from the owner
- Company name is **Prachaar**.
- All data is dummy until the owner replaces it.
- The UI must be modern and attractive.
- Phases 1–3 are approved with dummy and default data; Phase 4 was authorized on 2026-12-19.
- On 2026-12-19 the owner instructed commencement of Phase 6, accepting the Phase 4 implementation baseline and progressing from the completed Phase 5 foundation.
