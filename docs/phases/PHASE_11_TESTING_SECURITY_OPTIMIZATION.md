# Phase 11 — Testing, Security and Optimization

Status: **implemented; awaiting owner review.** Delivers the roadmap's "testing, security review, performance and SEO checks → test report and fixes". No business functionality, endpoints, tables or packages were added.

## Summary

| Area | Result |
| --- | --- |
| Real bugs found and fixed | 5 (two public HTTP 500s, one admin HTTP 500, admin 401/429 responses missing private headers, soft-404/redirect status on first request) |
| New defences | Security headers (API + site), Content-Security-Policy, trusted-proxy support, public-read limiter allowlist, production preflight command, real HTTP 404/308 via Proxy |
| Backend tests | 186 (was 157): MariaDB 10.4 **all pass**; SQLite all pass (9 MariaDB-only constraint tests skipped by design) |
| Frontend automated checks | 13 crawl/SEO/security/performance checks, 8 real-browser checks (7 public + 1 admin), 6 admin end-to-end checks |
| Static checks | ESLint, `tsc`, Pint clean; `composer audit` and `npm audit` report no known vulnerabilities |
| Performance | Homepage JavaScript 231 KB → 193 KB gzipped; every other page ≈ 180 KB (Next.js + React baseline); public API uses a constant 1–7 queries per request |

## Defects found and fixed

| # | Defect | Impact | Fix |
| --- | --- | --- | --- |
| 1 | `GET /api/redirects?path[]=x` returned **500** (closure validation rule cast an array to string) | Public endpoint error and log noise from a trivial probe | Rule only runs on strings (`ResolveRedirectRequest`) |
| 2 | `POST /api/inquiries` with `source_path` as an array returned **500** | Same, on the only public write endpoint | Same guard (`StoreInquiryRequest`) |
| 3 | Admin lists (`/api/admin/categories`, `services`, `faqs`) returned **500** for a `date_to` containing a NUL byte | Authenticated-only, but still a crash | `bail` + `string` on the date rules (`ListRequest`) |
| 4 | Admin **401/403/429** responses lacked `Cache-Control: no-store` and `X-Robots-Tag` (Laravel hoists auth/throttle middleware above route-group middleware) | Rejections could be cached; inconsistent privacy headers | `PrivateAdminResponse` now runs first in the priority list |
| 5 | First request for a never-seen catalogue URL returned **HTTP 200** (streamed shell) and renamed slugs redirected client-side only | Soft 404s for crawlers; weaker redirect signal | New `src/proxy.ts` decides 308/404 before rendering (see below) |

Also corrected: a dummy service was named identically to its category, giving two pages the same `<title>` (renamed to "Other Documentation Help" in `dummy-content.json`).

## Security review

Reviewed and verified (tests in `backend/tests/Feature/Quality/` unless noted):

- **Headers.** API: `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, and `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`; HSTS only for genuine HTTPS in production; `X-Powered-By` removed. Site (`next.config.ts`): CSP, `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, HSTS + `upgrade-insecure-requests` when `NEXT_PUBLIC_SITE_URL` is https, `poweredByHeader: false`; `/admin/*` is `no-store` and `noindex`.
- **CSP.** `default-src 'self'`; scripts `'self' 'unsafe-inline'` (see limitation below); network and images only to the site and the API origin (derived from `NEXT_PUBLIC_API_BASE_URL`); `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`. Development additionally allows `eval` and websockets for hot reload. Verified in real Chrome: no violations on 11 public pages and 10 admin pages, while a foreign `fetch`, `eval` and a foreign iframe are blocked.
- **CORS.** Single configured frontend origin with credentials; foreign origins are never reflected (tested, including look-alike origins and `null`).
- **Authentication and CSRF.** Verified against a real running server: foreign-origin requests carrying a valid session cookie are unauthenticated (401); same-origin writes without the XSRF token are 419; **every** state-changing admin route is CSRF-checked (route-discovery test); session fixation, throttling (per email+IP and per IP), generic login errors, immediate revocation and password-change session rotation were already covered and still pass. No registration or password-reset routes exist.
- **Input handling.** Wrong-typed and hostile input (arrays, objects, NUL bytes, oversized values, SQL/LIKE metacharacters, HTML) is fuzzed against every public endpoint, the inquiry form and every admin write/list endpoint: only 4xx validation responses, never 500. Non-numeric/huge ids are 404. Mass assignment of `is_admin`/ids is rejected.
- **Information disclosure.** With debug off, unhandled exceptions return no paths, class names or traces; public JSON contains no secrets, tokens or internal fields; the default Laravel welcome page was removed (`/` is a plain 404 on the API host); `route:cache` works (no closure routes).
- **Secrets and privacy.** `.env` files remain untracked; preflight output never prints secret values; inquiry responses never echo personal data; no Aadhaar/PAN collection (existing rule-level rejection still passes).
- **Dependencies.** `composer audit` and `npm audit`: no known vulnerabilities.

### New operational controls
- **`php artisan app:preflight [--strict]`** audits the environment before go-live (`APP_ENV`, `APP_DEBUG`, https URLs, CORS origins, Sanctum domains, secure/HTTP-only/SameSite cookies, session domain, non-root DB user and password, persistent cache/session, demo mode, indexing, admin account, storage link, writable paths). Read-only; exits non-zero on failures. Local development correctly reports many failures.
- **`TRUSTED_PROXIES`** (comma-separated IPs/CIDRs) makes client IP and HTTPS detection honour `X-Forwarded-*` only from those proxies (tested: spoofing from other addresses is ignored). Needed behind any load balancer, otherwise rate limits key on the proxy's IP.
- **`PUBLIC_API_UNTHROTTLED_IPS`** exempts exact server IPs (the Next.js server) from the **public read** limiter. This matters in production: all server-side rendering reads come from one IP and the default 120 requests/minute can be exhausted by a traffic spike or mass page revalidation (observed during testing). The inquiry limiter is never exempt (tested).

### Known limitations (accepted, documented)
- CSP allows `'unsafe-inline'` scripts. The site is statically prerendered, so a per-request nonce (which needs dynamic rendering) would remove the performance benefit; everything else in the policy is strict. Revisit only if the site ever renders owner-supplied HTML.
- Uploaded images keep their EXIF metadata (carried over from Phase 10); `expose_php` should be turned off in the production `php.ini` (the header is also stripped in code).
- Public-site freshness: pages refresh within about a minute of traffic; a build can embed cache entries up to an hour old from `.next/cache`, so deploy from a clean checkout (`.next` removed) to avoid launching with stale data.

## Performance and SEO

- **Query budget (backend).** Every public endpoint uses a constant number of queries independent of data volume (1–7 measured; guarded by a 10× data-growth test and a ≤10 budget); list endpoints cap `per_page` at 50; responses carry `Cache-Control` and `ETag` and revalidate with 304.
- **JavaScript (frontend).** Framer Motion is now loaded on demand (`LazyMotion` + `m`, `motionFeatures.ts`), cutting the homepage from 231 KB to 193 KB gzipped. All other pages sit at the Next.js/React baseline (~180 KB gzipped). The quality suite enforces a 200 KB gzipped budget per page and a 250 KB HTML budget; hashed assets are immutable-cached and gzip-compressed.
- **SEO (checked on every crawled page, demo and launch state).** Unique `<title>` ≤ 70 chars, meta description, canonical URL equal to the page URL, exactly one `<h1>`, `lang`, viewport, Open Graph, valid JSON-LD, sitemap = crawlable canonical URLs only (no admin), `robots.txt` and `noindex` behave correctly in both demo state (everything blocked) and launch state (site allowed, `/admin` blocked and `noindex`).
- **HTTP status handling (the open item from PROJECT_STATUS).** `src/proxy.ts` runs before rendering for `/services/:category`, `/services/:category/:service` and `/blog/:slug`. It compares the path with the API sitemap (cached in memory 15 s, re-read at most every 5 s when an unknown path arrives, so content created in the admin panel is reachable within seconds), answers a renamed slug with a permanent **308**, and everything else with a real **404** page. It **fails open**: if the API is unreachable, slow (2 s timeout), throttled, or its sitemap is empty or disabled, the request falls through to the normal page, which still shows the right UI.

## How to run the checks

Backend (from `backend/`):

```powershell
php artisan test                      # SQLite in memory, no setup
vendor/bin/pint --test
composer audit

# Full run including the MariaDB/MySQL-only constraint tests (use a throwaway database):
$env:DB_CONNECTION="mysql"; $env:DB_HOST="127.0.0.1"; $env:DB_PORT="3307"
$env:DB_DATABASE="csc_test"; $env:DB_USERNAME="root"; $env:DB_PASSWORD=""
php artisan test
```

Frontend (from `frontend/`; needs the API and a **production** build running, e.g. `npm run build; npm start` and `php artisan serve`; use a scratch database for the last two):

```powershell
npm run lint; npx tsc --noEmit; npm audit
$env:SITE_URL="http://localhost:3000"; $env:API_URL="http://localhost:8000/api"
npm run test:quality                 # crawl, SEO, a11y basics, headers, budgets, API + inquiry end to end
$env:EXPECT_INDEXABLE="true"; npm run test:quality   # launch-state assertions
$env:ADMIN_EMAIL="..."; $env:ADMIN_PASSWORD="..."    # never stored in the repo
npm run test:admin-flow              # login, CRUD, slug rename -> 308, delete, logout (creates/deletes records)
npm run test:browser                 # headless Chrome (CHROME_PATH), console/CSP errors, forms, mobile overflow, admin panel
```

`test:admin-flow` and `test:browser` write records (a test category/service, two inquiries): run them only against a scratch or staging database, never production. The suites use Node's built-in test runner and the Chrome DevTools Protocol — no packages were added. Local note: the PHP built-in server is single-threaded, so slow API calls can make the proxy fail open; production should use PHP-FPM or equivalent.

## Verification actually run

- Backend: 186 tests. MariaDB 10.4 (temporary database, dropped): all pass. SQLite: 177 pass, 9 skipped (MariaDB-only). Pint passes. New tests were checked to **fail without their fixes** (hostile-input 500s, private headers).
- Frontend: ESLint and `tsc` clean; production build succeeds; `proxy.ts` registered.
- Against a real stack (scratch MariaDB database seeded with the dummy catalogue, API in `APP_ENV=production`/`APP_DEBUG=false`, production Next build, isolated ports; all dropped/stopped afterwards): quality suite 13/13 in demo state (three consecutive runs) and 13/13 in launch state after enabling indexing through the admin API; admin flow 6/6 (also with debug off); browser suite: the admin-panel check (login guard, all 10 modules, logout) passed in an earlier run (7/7 with credentials), and the final run of the 7 public checks passed with the admin check skipped (no credentials supplied); a harness self-check proved CSP violations are detected.

## Not done / out of scope

- No third-party load-testing or Lighthouse tooling (not an approved dependency); budgets and query counts stand in for them. Core Web Vitals should be measured on the real host in Phase 12.
- No automated screen-reader testing; accessibility checks cover labels, names, alt text, heading order and keyboard-reachable controls only structurally.
- Hosting-level items (TLS, PHP-FPM, security headers on `/storage`, backups, log rotation, monitoring) belong to Phase 12.
