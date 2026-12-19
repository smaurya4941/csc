# Phase 8 — Inquiry System and Complete Frontend Integration

Status: **implemented; awaiting owner review.** Delivers Milestone 1 scope: a fully functional public website backed by the Laravel API and database. Admin authentication/management (Phases 9–10) is not included, so inquiries are stored but can only be read directly in the database until Phase 10.

## Backend

**Table `inquiries`** (migration `2026_12_20_000013`) exactly as in the schema doc: unique `submission_token`, all specified indexes, `service_id` FK `RESTRICT`, service-name snapshot, `consent_at`, `privacy_policy_version`, `status` (`new`), `status_changed_at`. CHECK constraints: type/status enums, `+91` + 10-digit mobile shape, service required for `service`/`callback`, message required for `general`, policy version ≥ 1. No IP, user agent, files, identity numbers or account reference are stored. `consent_at`/`status_changed_at` are `DATETIME` (UTC), because MariaDB rejects non-null `TIMESTAMP` without a default.

**Endpoint `POST /api/inquiries`** (contract: API spec §4)
- JSON only (`415` otherwise); unknown keys, uploads, arrays for scalars → `422`.
- Rules: UUID token; type; name 2–100; mobile `[6-9]` + 9 digits with optional `+91` (normalized to `+91XXXXXXXXXX`); optional email ≤ 254; city ≤ 100; message ≤ 1000 (required for `general`); `consent` must be boolean `true`; policy version integer. Free text rejects HTML markup and PAN/Aadhaar-like patterns (`App\Rules\NoIdentityNumbers`).
- Server-side truth: consent timestamp, status, service-name snapshot. Service must be public (active + active category) and `source_path` must be `/` (callback), `/contact` (general) or the service's canonical path; otherwise `422`.
- Policy version mismatch → `409 privacy_policy_changed`.
- Idempotency: the token is matched against the stored normalized fields **before** dynamic checks. Same content → `200` with the same message (no second row); different content → `409 submission_conflict`. A unique-token race is resolved by reading the winner back (covered by tests).
- Honeypot `website`: any value returns a generic `422` and stores nothing.
- Throttle: 5/min and 30/hour per IP (`INQUIRY_RATE_PER_MINUTE`, `INQUIRY_RATE_PER_HOUR`) → generic `429` with `Retry-After`.
- Responses contain only a thank-you message — never submitted values or ids. `submission_token` is hidden on the model.
- Public routes are now excluded from Sanctum's stateful middleware, so browser requests from the frontend origin need **no CSRF token and receive no cookies** (this also removes the cookie-on-public-GET issue noted earlier).

Code: `app/Services/Inquiries/InquiryService.php`, `app/Http/Requests/Public/StoreInquiryRequest.php`, `app/Http/Controllers/Api/Public/InquiryController.php`, `app/Exceptions/InquiryConflictException.php`, `app/Http/Middleware/RequireJsonContent.php`.

## Frontend integration
- `src/lib/content.ts` now calls the API (no dummy imports): settings, categories, services (+filters), service detail, FAQs, blog, legal pages, sitemap, redirects. Reads use Next.js Cache Components (`'use cache'`, 1-minute revalidation, tag `content`); failed API calls throw and are never cached. Free-text service search deliberately bypasses the cache.
- `src/lib/api.ts` — typed `ApiError`, `apiGet` (404 → `null`), `apiGetAll` (paginates).
- All pages, layouts, metadata, `sitemap.xml` (API sitemap with real `lastmod`) and `robots.txt` read live data. Renamed slugs redirect to the current URL (`src/lib/redirects.ts`, using `/api/redirects`); unknown paths show the 404 page.
- `InquiryForm` + `src/lib/inquiries.ts` submit to the API: keeps visitor input on any error; maps server field errors; one submission token per distinct payload (reused on retries, replaced when answers change, cleared on success); handles `policy_changed` (re-fetches version, un-ticks consent), `conflict`, throttling, network/server failure; shows the server's confirmation only after the record is committed.
- The Phase 6 dummy JSON moved to `backend/database/seeders/data/dummy-content.json` (single isolated dummy-data location; local seeding only).

## Verification (actually run)
- Backend: 79 tests pass on MariaDB 10.4 (temporary `csc_test` DB, since dropped); 70 pass + 9 DB-constraint tests skipped on SQLite. New: 24 inquiry API tests (validation matrix, normalization, replay, conflict, race, policy change, honeypot, throttle, 415, CORS preflight, no-cookie/no-CSRF from the frontend origin) plus inquiry DB-constraint tests. Pint passes.
- Frontend: ESLint and TypeScript clean; `next build` generated all 43 pages from the live API.
- Production server smoke (HTTP): home, services, categories, services detail, blog, FAQs, about, contact, legal, sitemap, robots all 200; sitemap lists API paths with `lastmod`.
- Real browser (headless Chrome via DevTools protocol, production build): empty-submit shows 4 field errors; contact, service-detail and home-callback forms each saved a row through the real API (CORS verified) and showed the server confirmation; fields cleared after success; a PAN-like message was rejected with the input retained. Rows were verified (type, normalized mobile, service snapshot, source path, status `new`) and the test rows deleted afterwards.
- Redirect flow: renaming a service slug through `CatalogueSlugManager` made the old frontend URL redirect to the new one; reverted afterwards.
- Real API ↔ client module (Node): success, replay, conflict, validation, stale policy, throttle outcomes all mapped correctly.

## Known issues / notes
- The frontend build and dev server need the backend running (content is fetched at build time). Rebuild (`npm run build`) after changing `NEXT_PUBLIC_API_BASE_URL`.
- Under streaming, an unknown URL and a renamed-slug redirect are served with HTTP 200 (the redirect as a meta refresh plus a 308 marker) rather than a true 404/308 status. Fix candidates (proxy-level redirect/404) belong to Phase 11 SEO QA.
- Inquiries are write-only until Phase 10 (admin list, status, notes). No email/SMS notification exists by design.
- Cached content can lag admin edits by up to ~1 minute until Phase 10 adds on-demand revalidation (`revalidateTag("content")`).
- The sitemap and service/blog `generateStaticParams` require at least one published item; an empty catalogue would need a fallback.
- No multi-process load test of concurrent submissions; the race path is covered by a deterministic test (Phase 11).
- Local MariaDB, not MySQL 8, was used for verification.
