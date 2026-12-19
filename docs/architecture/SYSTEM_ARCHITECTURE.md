# System Architecture — Prachaar V1.0

Part of [Phase 4](../phases/PHASE_04_ARCHITECTURE_DATABASE_API.md). Accepted implementation baseline when the owner authorized Phase 6.

## 1. Architecture

```mermaid
flowchart TD
    Visitor[Public visitor] --> Next[Next.js public website]
    Admin[Authorized staff] --> NextAdmin[Next.js admin panel]
    Next -->|SSR content reads| API[Laravel REST API]
    Visitor -->|Public inquiry JSON| API
    NextAdmin -->|Sanctum session and CSRF| API
    API --> Catalog[Catalogue]
    API --> Content[Content and settings]
    API --> Inquiry[Inquiry management]
    API --> Auth[Admin authorization and dashboard]
    Catalog --> DB[(MySQL)]
    Content --> DB
    Inquiry --> DB
    Auth --> DB
    Content --> Media[Laravel public image storage]
```

Two applications share one repository and one Laravel-owned database. Next.js obtains data through REST contracts; all database access, authorization and validation occur in Laravel. Local development continues on ports 3000 and 8000. The frontend server and browser use native Fetch. The backend uses Eloquent models and relationships, Form Requests, API Resources, migrations, service classes for multi-step operations, and Laravel's native middleware.

### Backend modules

| Module | Domain ownership and responsibilities |
| --- | --- |
| Catalogue | Categories, services, price rules, steps, document checklists, related services |
| Content | Blogs, FAQs, legal pages, site/contact/SEO settings, site imagery |
| Routing/SEO | Canonical route generation and redirect history, public metadata and sitemap entries; reads Catalogue and Content |
| Inquiries | Inquiry submission, validation, consent, lifecycle, staff notes; verifies service visibility through Catalogue |
| Administration | Admin session, authorization, password change, dashboard aggregation from existing modules |

Organize related controllers, requests and resources under domain or public/admin subnamespaces in the existing `app/Http/` directories. Keep Eloquent models in `app/Models/` and multi-entity write logic in `app/Services/`. Existing framework layout and the health controller remain valid. Shared service visibility and route generation must be reused across public reads, sitemap, redirects and inquiry validation. Use eager loading on resource lists/details to avoid per-row queries.

```text
backend/
  app/
    Models/                    domain entities and relationships
    Http/
      Controllers/PublicSite/   successful public HTTP requests
      Controllers/Admin/       authenticated management endpoints
      Requests/                 request validation and authorization
      Resources/                public and admin response mapping
    Services/                  transactions and reusable domain operations
  routes/api.php                API route groups and middleware
  database/migrations/          ordered schema migrations
  database/seeders/             local fixture import (Phase 7)
  tests/Feature/                endpoint and business-rule coverage
```

## 2. Frontend boundaries

```text
frontend/src/
  app/
    (public)/                  public layout and pages
    admin/                     admin layout and protected pages (Phase 9+)
    layout.tsx                 root language, font and defaults
    not-found.tsx              global 404
    error.tsx                  friendly error boundary
    sitemap.ts                 canonical public URLs
    robots.ts                  crawler directives
  components/
    layout/                    header, footer, mobile actions
    ui/                        buttons, cards, accessible accordions
    services/                  service details, pricing, documents
    inquiries/                 shared inquiry form variants
  lib/                         native Fetch client and public data access
  types/                       contract types
  data/dummy/                  one typed fixture catalogue for Phase 6
```

Server components render navigation, homepage sections, service listings and details, blogs, FAQs and legal content. Client components are used for the mobile menu, forms, search interactions and Framer Motion. Implement loading, empty and error states for data-dependent routes. Respect reduced motion and the Phase 3 design system. In Phase 6, read the installed Next.js framework documentation before implementing the routes and rendering strategy.

| Public route | Data dependencies |
| --- | --- |
| `/` | Settings, featured categories/services, latest three blogs, top FAQs |
| `/services` | Settings, active categories and active services, optional category and name filters |
| `/services/[category]` | Category metadata and services in that category |
| `/services/[category]/[service]` | Service detail with price, steps, document checklist, FAQs, related services |
| `/about`, `/contact` | Managed settings, about content, inquiry service options |
| `/blog`, `/blog/[slug]` | Published blog listing and post detail |
| `/faqs` | Public FAQs grouped by category/general |
| `/privacy-policy`, `/terms-and-conditions`, `/disclaimer` | Corresponding legal-page content |
| `/sitemap.xml`, `/robots.txt` | Public canonical URLs and configured crawler policy |
| `/admin/login` | Admin login form (Phase 9) |
| `/admin`, `/admin/categories`, `/admin/services`, `/admin/faqs`, `/admin/blogs`, `/admin/inquiries`, `/admin/settings`, `/admin/legal-pages` | Protected admin pages and details/edit screens (Phases 9–10) |

Pricing, steps, required documents and related services are edited via the service management module. Contact information, home/about content and SEO settings are sections of website settings. The public layout uses managed contact information consistently. The service search filters service names, with the category selection retained in URL search parameters.

### Content providers and dummy data

- Phase 6 creates one fixture manifest under `frontend/src/data/dummy/` and a typed loader using the public API resource types. Fixture values have stable IDs and slugs and match the public contract. Centralize images, settings, legal placeholders, prices and testimonial/statistic content here.
- Dummy contact fields use null or clearly invalid display placeholders, such as `hello@prachaar.example`. Disable contact actions when a valid business destination has not been provided. Fictional testimonials and statistics are marked as dummy; production content requires verification.
- Phase 7 imports the same manifest using a local-only Laravel seeder within the monorepo. Import entities in dependency order, map relationships by fixture keys/slugs, and validate data. This avoids maintaining a separate set of business sample values in PHP. Never run the dummy import against a production database.
- Phase 8 replaces the dummy provider with Laravel reads behind the same typed data-access functions. A real API failure produces a friendly error, rather than fabricating content from fixtures. The public form becomes a real submission only in Phase 8.

### Rendering, freshness and SEO

Use server-rendered content and a common metadata builder (page SEO override, then managed defaults). Canonical URLs are constructed from the configured public site origin and resource path; the site origin is deployment configuration. Use short-lived public content caching only with an explicit freshness strategy; default to fresh server data on navigation during integration to ensure updates appear. Admin, authentication and inquiry responses are private, uncached. Static assets can use normal browser caching.

Sitemap generation uses the Laravel sitemap entries containing public canonical paths and last modification dates. Robots and sitemap visibility follow settings; draft and inactive content are omitted even if its URL is known. Set canonical metadata and appropriate Organization/LocalBusiness, service, breadcrumb and published-article structured data using only corresponding verified visible content. FAQ structured data describes the actual rendered questions and answers. Dummy staging uses noindex and excludes unverified business claims from structured data.

Historical route changes are resolved through the redirect contract in the API specification. On a missing dynamic page, Next.js checks for an authorized public redirect and returns HTTP 308 to its current canonical path, otherwise renders the 404. The same publication rule applies to lists, details, relations and redirects.

## 3. Key workflows

### Public inquiry (Phase 8)

```mermaid
sequenceDiagram
    participant V as Visitor
    participant F as Next.js form
    participant A as Laravel public API
    participant D as MySQL
    V->>F: Enter inquiry and consent
    F->>A: POST /api/inquiries (JSON, submission token)
    A->>A: Rate limit, validate, check honeypot
    A->>D: Store inquiry or match prior submission
    D-->>A: Committed
    A-->>F: Generic confirmation
    F-->>V: Success and contact options
```

The callback form and service inquiry require a selected active service. The general contact form allows optional service selection and requires a message. Submit buttons are disabled while sending. Retain inputs on failure, and reuse the request token for retry until a successful submission or an intentional edit. Show friendly validation, throttling and network error states. The server stores private contact details and consent in one transaction. Inquiries begin as `new`; notification is dashboard-based once the admin milestone is implemented.

### Admin session and content management (Phases 9–10)

1. Staff opens `/admin/login` and receives the Laravel CSRF cookie using a credentialed request to `/sanctum/csrf-cookie`.
2. Staff logs in with email/password. Laravel regenerates the session and checks explicit admin authorization. The frontend verifies `/api/admin/me` before rendering protected pages.
3. Admin mutations use native Fetch with credentials and the decoded XSRF token header. On 401, return to login; on 419, re-establish the CSRF cookie and retry once when safe. Password change verifies the current password; logout invalidates the session and regenerates the CSRF token.
4. Laravel validates edits, applies transactional writes where relationships/redirects are affected, and returns the resulting resource. Next.js refreshes current data; public reads reflect committed changes.

Production prefers one HTTPS origin with the host routing `/api/*`, `/sanctum/*` and Laravel public image URLs to the backend, alongside Next.js pages. Localhost ports are separate origins on the same host. The production alternative is a configured same-site frontend/API pair with suitable session cookie scope. Laravel CORS and Sanctum stateful domains must match the actual environment. Protected SSR calls forward the relevant session cookie and configured first-party origin to Laravel and use uncached requests. Middleware/page guards improve navigation; every protected backend action independently requires an authorized admin.

## 4. Security and privacy boundaries

- Public reads and the inquiry endpoint use stateless routing without the Sanctum stateful session middleware. Phase 8 must explicitly configure this separation so a first-party browser can submit a guest inquiry without an admin session. Admin routes retain the Sanctum SPA middleware and CSRF validation.
- Public inquiry routes accept JSON only, throttle by trusted client IP, reject a populated honeypot and unexpected fields, validate allowable source pages and services, and never expose inquiry details. Do not trust arbitrary forwarded IP headers.
- Public forms request name, mobile, optional email/city/message and consent only as approved. Display the identity-number warning; reject obvious Aadhaar/PAN patterns in free text and all file/identity fields. Store plain text, escape on display, and exclude submitted values from logs and errors.
- Use Laravel's native password hashing, session handling, login throttles, admin policy/middleware checks and Eloquent parameter bindings. Keep credentials in ignored local environment files or hosting configuration. Use HTTPS and disable debug output in production.
- Media uploads belong to authorized admin content workflows. Validate actual MIME, dimensions and file size; generate storage paths server-side. Serve only validated public content images. Inquiry attachments are excluded.
- Direct Call and WhatsApp URLs are generated from validated business contact settings. No external messaging, government or payment service is involved.

## 5. Operational design

- MySQL remains the single persistence layer. Preserve lightweight file session/cache and synchronous queue defaults; no additional server or package is required.
- The existing `/api/health` endpoint continues as a liveness check. Database readiness and migration status are verified separately during setup/deployment.
- Public reads return bounded collections, deterministic ordering and targeted indexed queries. The frontend handles API timeouts and unavailable content gracefully. Use optimized images and minimize client-side JavaScript.
- Log application errors with request context that excludes personal data and secrets. Keep local debug settings separate from production. Back up the database and content image storage together with access restrictions, rotation and restore verification in Phase 12.
- Phase 11 will test resource visibility, validation, inquiry retries, admin authorization, redirects, content changes, accessibility and mobile performance. Hosting, retention procedure and real business content verification are launch decisions.

See [database schema](../database/DATABASE_SCHEMA.md) and [API specification](../api/API_SPECIFICATION.md) for implementation-level contracts.
