# Phase 7 — Backend Core Modules and Public APIs

Status: **implemented; awaiting owner review.** Scope follows the accepted Phase 4 baseline ([schema](../database/DATABASE_SCHEMA.md), [API](../api/API_SPECIFICATION.md)). Inquiries (Phase 8), admin auth (Phase 9) and admin management (Phase 10) are **not** included. The frontend is not yet wired to this API (Phase 8).

## What was built

### Database (12 migrations, `backend/database/migrations/2026_12_20_*`)
`media_assets`, `service_categories`, `services`, `service_steps`, `service_documents`, `related_services`, `faqs`, `blog_posts`, `blog_post_service`, `legal_pages`, `site_settings`, `url_redirects` — exactly as specified in Phase 4 (columns, lengths, composite PKs, indexes, FK delete behaviour).

Integrity is enforced **in the database**, not only in PHP. CHECK constraints (MySQL 8.0.16+ / MariaDB 10.2+; created by `App\Support\SchemaChecks`, skipped on SQLite):
price shape per `price_type`, non-negative price, FAQ single scope, no self-related service, blog status enum and "published ⇒ has date", legal slug whitelist and version ≥ 1, settings singleton (`id = 1`), redirect has exactly one target, media MIME/size/dimension limits.
FKs: images/categories/services referenced by other rows are `RESTRICT`; owned children (steps, documents, relations, service FAQs, aliases) `CASCADE`.

### Backend modules
| Area | Location |
| --- | --- |
| Eloquent models with `public()` / `published()` / `ordered()` scopes | `app/Models` |
| Public resources (exact Phase 4 JSON shapes) | `app/Http/Resources/Public` |
| Query validation (Form Requests) | `app/Http/Requests/Public` |
| Thin controllers | `app/Http/Controllers/Api/Public` |
| Redirect resolution, sitemap assembly | `app/Services/Public` |
| Slug/path integrity (`PathRegistry`, `CatalogueSlugManager`) | `app/Services/Catalogue` |
| Routes | `routes/api/public.php` |
| Factories, seeders | `database/factories`, `database/seeders` |

### Public endpoints
`GET /api/settings`, `/categories`, `/categories/{slug}`, `/services`, `/categories/{category}/services/{service}`, `/faqs`, `/blogs`, `/blogs/{slug}`, `/legal-pages/{slug}`, `/sitemap`, `/redirects?path=` (plus the existing `/health`). Contract: the API specification, sections 1–3.

Behaviour highlights
- Visibility: a service is public only if it **and** its category are active; FAQs also require any linked category/service to be public; posts need `status=published` and `published_at <= now`. Invisible entities return a generic 404.
- Common `{data, meta}` envelope, `page` ≥ 1, `per_page` 1–50 (sitemap 1–100). Out-of-range pages return an empty list; invalid parameters return 422; conflicting FAQ filters return 422.
- Deterministic ordering (category order/id → service order/id; blogs newest first; sitemap by path).
- `q` search escapes LIKE wildcards (`ESCAPE '!'`, portable across MySQL/MariaDB/SQLite).
- Effective `allow_indexing` is forced `false` while `is_demo` is true or outside production. `privacy_policy_version` is read from the privacy-policy row.
- Sitemap `last_modified` is derived from the page and its children (child models touch their service). Empty when `sitemap_enabled=false`.
- Prices are exact decimal strings (`"999.00"`), currency INR.
- Production hygiene: generic JSON 404/405/429 bodies (no model names or stack details), per-IP throttle (`public-api`, default 120/min), `Cache-Control` + `ETag` with `304` support, lazy-loading guard in non-production to catch N+1 queries, public routes need no cookies/CSRF.

### URL redirect integrity
Slugs must be changed only through `CatalogueSlugManager` (to be used by Phase 10 admin modules). In one transaction it locks the settings row, rejects paths already used by another entity, a historical alias or a fixed page (422 `slug` error), saves the entity and records old paths as aliases pointing straight at the entity (no chains). Category slug changes preserve every child service path; reassigning a service's category does too; reverting a slug releases its own alias.

### Seeding
- `BaselineSeeder` — **production-safe**: only the singleton settings row and three legal-page rows (placeholders, indexing off); never overwrites edits.
- `DummyContentSeeder` — **local only** (throws in production): imports the Phase 6 dummy fixtures (now `backend/database/seeders/data/dummy-content.json`) so API and UI share identical dummy content (all dummy, to be replaced by the owner).
- `DatabaseSeeder` runs the baseline always and dummy content outside production. **No users or credentials are seeded** (the scaffold test user was removed).

Fresh local setup: `php artisan migrate --seed`. Production: `php artisan migrate --force && php artisan db:seed --class=BaselineSeeder --force`.

### Configuration (`config/prachaar.php`, `.env.example`)
`PUBLIC_API_RATE_LIMIT` (default 120), `PUBLIC_API_CACHE_SECONDS` (default 60; 0 disables).

## Verification (what was actually run)
- `php artisan test` (SQLite in-memory, default): **47 passed, 8 skipped** (the skipped tests need real CHECK constraints).
- Same suite against MariaDB 10.4 (`DB_CONNECTION=mysql DB_PORT=3307 DB_DATABASE=csc_test`, a temporary database, since dropped): **55 passed, 0 skipped**, including database-level constraint tests.
- Migrate, full rollback, `migrate:fresh --seed` verified on MariaDB; dummy importer refuses to run with `APP_ENV=production`.
- Live HTTP check against the seeded `csc_db`: API output for settings, all 5 categories, all 13 service details (steps, documents, FAQs, related services), 17 FAQs and 3 legal pages equals the Phase 6 fixtures (timestamps aside).
- Laravel Pint passes.

## Known limitations / notes
- Not yet run against MySQL 8 proper (only MariaDB 10.4 locally); CHECK syntax used is standard for both.
- Media files: only metadata/URL generation exists; uploads and `php artisan storage:link` are Phase 10.
- Sitemap is assembled in memory (fine for hundreds of URLs; revisit with caching if the catalogue grows into the thousands).
- Public caching headers assume no `Set-Cookie` on these routes; browser calls from the frontend origin still receive Sanctum session cookies (already noted for Phase 9).
- Concurrency: path serialisation uses a row lock on `site_settings`; it is covered by transactional tests, not by a multi-process load test (Phase 11).
- Frontend integration, inquiry persistence, admin endpoints: later phases.
