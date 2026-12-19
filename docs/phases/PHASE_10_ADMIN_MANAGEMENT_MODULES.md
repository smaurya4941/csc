# Phase 10 — Admin Management Modules

Status: **implemented and approved by the owner.** Delivers the admin CRUD screens and APIs specified in `docs/api/API_SPECIFICATION.md` sections 6–8: categories, services (with pricing, steps, required documents, related services), FAQs, blog posts, legal pages, website settings (contact, branding, home/about content, SEO), media library, and inquiry handling (status workflow and internal notes). No customer-facing functionality was added.

## Setup note
Uploaded images are stored on the `public` disk. Run `php artisan storage:link` once per environment so image URLs resolve (`public/storage` is git-ignored).

## Backend
All routes live in `routes/api/admin.php` behind `auth:sanctum` + `admin` (+ `throttle:admin-api`, 240/min per admin; uploads additionally 20/min). The `admin` middleware now runs **before** route-model binding, so non-admins get 403 for every URL and cannot probe which record ids exist.

| Module | Endpoints |
| --- | --- |
| Categories | `GET/POST /admin/categories`, `GET/PATCH/DELETE /admin/categories/{id}` |
| Services | same pattern on `/admin/services`; payload may carry `steps`, `required_documents`, `related_services` |
| FAQs | `/admin/faqs` CRUD |
| Blogs | `/admin/blogs` CRUD (publish/unpublish through `status`) |
| Legal pages | `GET /admin/legal-pages`, `GET/PATCH /admin/legal-pages/{slug}` |
| Settings | `GET/PATCH /admin/settings` |
| Media | `GET/POST /admin/media`, `GET/PATCH/DELETE /admin/media/{id}` |
| Inquiries | `GET /admin/inquiries`, `GET /admin/inquiries/{id}`, `PATCH .../status`, `GET/POST .../notes` |

Key behaviours
- **Validation**: Form Requests per module; unknown keys are rejected (`id`, timestamps, `user_id`, paths, etc. cannot be mass-assigned); plain-text rule rejects HTML tags in every text field; icon keys come from an approved list (`config/prachaar.php`); numeric ids only (`whereNumber`).
- **Slugs and URLs**: every slug/category change goes through `CatalogueSlugManager` (locks the settings row, checks reserved/duplicate/alias paths, records redirects). Conflicts return a 422 field error on `slug`.
- **Services**: scalars and collections are saved in one transaction by `ServiceWriter`. Omitted collections are preserved; supplied ones replace the stored set (ids kept, new rows inserted, missing rows removed). Unowned or duplicate child ids are 422 and roll everything back. Price type and amount are validated after merging; switching to *contact us* clears amount and unit. A service cannot relate to itself.
- **Delete rules (409 `has_dependencies`)**: category with services or FAQs; service with inquiries; image still used by a category, blog post or settings. FAQs and blog posts delete freely (links cascade).
- **Blogs**: publishing without a date stamps *now*; future dates are rejected; returning to draft hides the post immediately.
- **Legal pages**: fixed three slugs, no create/delete/rename; `version` increases only when title or content really changes (it identifies the consented privacy-policy text).
- **Settings**: singleton row locked during update; partial updates; arrays replace; `page_seo` merges per page; phones in E.164 (max 3), https-only URLs, key whitelists for every JSON list, favicon must be PNG, title template must contain `{title}`. The admin resource shows the configured `allow_indexing` plus `effective_allow_indexing` (still forced off in demo mode and outside production).
- **Media**: type, size (≤ 2 MiB) and dimensions (≤ 4096²) are checked from the real file content (not the name or client MIME); the server generates the path (`media/YYYY/MM/<uuid>.<ext>`); SVG and non-images are rejected; the file is removed from disk after the row is deleted.
- **Inquiries**: list filters `q` (name substring or mobile — exact for a full number, fragment otherwise; LIKE wildcards escaped), `status`, `service_id`, inclusive `date_from`/`date_to` in Asia/Kolkata. Status moves are forward-only (`new→contacted→in_progress→completed`, any open status→`closed`); disallowed moves return 409 `invalid_status_transition`; repeating the current status is a harmless no-op that keeps `status_changed_at`; the row is locked during the change. Notes are append-only, authored from the session (author id and a name snapshot are stored, so history survives account removal), 1–2000 chars, and reject identity-number patterns and HTML. There is no inquiry delete, create or export endpoint. The submission token is never returned.

Database: migration `2026_12_22_000015_create_inquiry_notes_table` (`inquiry_notes`: inquiry FK cascade, nullable user FK set-null, author name snapshot, body ≤ 2000, index on `(inquiry_id, created_at, id)`).

## Frontend (`/admin/...`, never indexed)
Sidebar: Dashboard, Inquiries, Categories, Services, FAQs, Blog posts, Legal pages, Media, Settings, Account. Each module has a list (search, filters, pagination, loading/empty/error states) and an editor. Edit screens use `?id=` query parameters (`/admin/services/edit?id=3`) so they work with Cache Components without dynamic-route plumbing.
- Shared kit (`components/admin/kit.tsx`): data hooks, labelled fields with inline server errors, ordered-list editor (add/remove/reorder), two-step delete confirmation, unsaved-changes guard, consistent handling of 401 (session ended), 409, 422, 429 and network failures.
- Slugs auto-fill from names until edited; services show whether they are live; blogs have draft/publish with date; inquiries show one-tap Call and WhatsApp links (from the stored normalised number) and escape all submitted text; settings are grouped (branding, contact, home, about, footer/SEO); the image field selects from the library or uploads a new image with alt text.
- Dashboard gained quick actions and links to inquiry details.
- Public pages are cached by Next.js for about a minute, so edits appear on the website within a minute or two.

## Verification (actually run)
- Backend: 157 tests pass on MariaDB 10.4 (temporary DB, dropped); 148 pass + 9 MariaDB-only constraint tests skipped on SQLite; Pint passes. 49 new tests cover: 401/403 on every management route, private headers, category/service/FAQ/blog/legal/settings/media/inquiry behaviour listed above, atomic rollbacks, alias creation, dependency blocks, price merging, upload hardening, transition map, India-day filters, notes and author integrity.
- Frontend: ESLint clean, `tsc` clean, `next build` succeeds with all new routes.
- Real browser (headless Chrome, production build, isolated `csc_e2e` database that was dropped afterwards): created and edited a category and a priced service with step and document (public API then showed them; old slug redirected); category delete blocked with a clear message; FAQ and blog draft → publish (HTML rejected, draft hidden publicly); inquiry detail, status transition, note (identity number rejected); settings validation and save (public API reflected it); legal edit bumped the policy version; PNG upload through the media page; logged-out redirect.

## Known issues / notes
- Select lists (categories, services, images) load the first 50 records (the API page limit); a search-as-you-type picker is a Phase 11/12 refinement.
- Blog and legal text is plain text with paragraphs (rich text remains [TBC]).
- Images are stored as uploaded (no re-encoding, so EXIF metadata is kept); admins should upload site artwork only.
- `PUT` also reaches the update handlers (Laravel's resource routes); it behaves exactly like `PATCH`.
- Public-site freshness depends on the Next.js cache (about one minute); no on-demand revalidation was added.
- CSV export and inquiry deletion remain out of V1.0 as specified.
