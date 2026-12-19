# REST API Specification — Prachaar V1.0

Part of [Phase 4](../phases/PHASE_04_ARCHITECTURE_DATABASE_API.md). Accepted contract for frontend and backend implementation. Local API base is `http://localhost:8000/api`. The public read endpoints (Phase 7) `POST /api/inquiries` (Phase 8) the admin authentication/dashboard endpoints (Phase 9) and the admin management endpoints in sections 6–8 (Phase 10) are all implemented. Phase 10 notes: delete conflicts return `{message, code: "has_dependencies"}`; `PATCH /api/admin/inquiries/{id}/status` returns 409 `invalid_status_transition`; inquiry notes are stored in `inquiry_notes` with an author-name snapshot; `PUT` behaves like `PATCH` on resource routes.

## 1. Common protocol

- Use HTTPS in production. JSON requests use `Content-Type: application/json` and `Accept: application/json`. Admin media upload uses `multipart/form-data`. API routes are prefixed `/api`; Sanctum's CSRF endpoint is outside that prefix.
- Resource and field names use `snake_case`. IDs are numeric positive integers; currency amounts are decimal strings or null; boolean flags are real JSON booleans. Timestamps are ISO 8601 UTC. Optional values are null; empty lists use `[]`.
- Read, create and update resource endpoints return `{"data": {...}}`. Delete returns HTTP 204 with no body. All list endpoints except `/api/sitemap` use a common collection envelope. `/api/sitemap` uses the same envelope with a larger page limit.
- Collection query parameters: `page` positive integer (default 1), `per_page` integer 1–50 (default 20). Sitemap permits 1–100 (default 100). Result ordering is stable and pagination metadata is independent of frontend layout. Invalid filters and bounds return 422. A valid page beyond the results is an empty collection.

```json
{
  "data": [],
  "meta": { "current_page": 1, "per_page": 20, "total": 0, "last_page": 1 }
}
```

### Status and error responses

| HTTP | Meaning |
| --- | --- |
| 200 | Read/update or successful inquiry replay |
| 201 | Created resource or first successful inquiry |
| 204 | Successful deletion/logout |
| 401 | Admin authentication required or invalid login |
| 403 | Authenticated user lacks admin authorization |
| 404 | Missing or publicly invisible entity |
| 409 | Conflict with dependent data, invalid status transition, or conflicting inquiry retry/current consent version |
| 415 | Unsupported request content type |
| 419 | Admin session/CSRF expired or invalid |
| 422 | Validation or invalid query/field values |
| 429 | Throttled; use `Retry-After` when supplied |
| 500/503 | Internal error or unavailable service; generic message in production |

Laravel's standard validation format is used, including nested fields (`steps.0.title`). Other errors supply a top-level `message` and, when needed for frontend branching, an explicit `code`. Avoid returning sensitive submitted values in error messages.

```json
{
  "message": "The given data was invalid.",
  "errors": { "consent": ["Please accept the privacy policy."] }
}
```

### Response headers and limits (Phase 11)

Every response carries `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer` and a restrictive `Permissions-Policy`; `/api/*` responses also carry `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, and HTTPS requests in production add `Strict-Transport-Security`. All `/api/admin/*` responses, **including 401, 403 and 429**, are `Cache-Control: no-store, private` with `X-Robots-Tag: noindex, nofollow`. Malformed or wrong-typed input (arrays, objects, NUL bytes, oversized values) always yields a 4xx validation response, never a 5xx. Public read endpoints are limited per client IP (`PUBLIC_API_RATE_LIMIT`); exact server IPs listed in `PUBLIC_API_UNTHROTTLED_IPS` (the Next.js server) are exempt from that limiter only. `TRUSTED_PROXIES` controls which proxies may supply `X-Forwarded-For`/`-Proto`.

## 2. Public endpoints

All public endpoints allow anonymous access. Public reads use an explicit public resource mapper and publication rules. They must never expose draft/private content, inquiry details, admin user information, storage internals or authentication configuration.

| Method and path | Query / behavior | Response |
| --- | --- | --- |
| `GET /api/health` | Existing liveness check, preserved | Existing `{"status":"ok","message":"CSC backend is running"}` |
| `GET /api/settings` | Public branding, contact, homepage/about and SEO values | `PublicSettings` |
| `GET /api/categories` | `featured` boolean optional; active categories, ordered | `Category[]`, paginated |
| `GET /api/categories/{category_slug}` | Active category by slug | `Category` |
| `GET /api/services` | Optional `category` slug, `featured` boolean, `q` service-name substring (1–100 chars), combine filters | `ServiceSummary[]`, paginated |
| `GET /api/categories/{category_slug}/services/{service_slug}` | Service must belong to the specified active category and be active | `ServiceDetail` |
| `GET /api/faqs` | Optional `category` slug, `service_id`, `group=general`; ordered; category filter includes service-derived grouping | `Faq[]`, paginated |
| `GET /api/blogs` | Published posts newest first, `published_at DESC, id DESC` | `BlogSummary[]`, paginated |
| `GET /api/blogs/{slug}` | Published post plus active related services and up to 3 other published posts | `BlogDetail` |
| `GET /api/legal-pages/{slug}` | One of the three fixed legal slugs | `LegalPage` |
| `GET /api/sitemap` | Canonical public paths only, ordered by path, includes fixed public pages, visible categories, services, posts and legal pages | `SitemapEntry[]`, paginated |
| `GET /api/redirects?path={encoded_old_path}` | Relative historical path, visible target only | `{"data":{"path":"/current/path"}}` or 404 |
| `POST /api/inquiries` | Validated guest submission | Generic confirmation (section 4) |

Public service ordering is category order/id, then service order/id; featured lists filter by flag and retain that deterministic order. FAQs are ordered by sort order/id. If a category filter resolves to an inactive/missing category, or a service-specific filter targets an invisible service, return 404. `group=general` cannot be combined with category/service filters. Selecting `featured=false` filters non-featured items. A published post must have `published_at <= now`. Public detail and redirect endpoints consistently return 404 for invisible entities. The homepage requests smaller page sizes for its featured lists and latest articles/FAQs.

## 3. Public resource shapes (TypeScript contract)

Types below show serialized fields and relationships. These are specifications for Phase 6 fixture/frontend types and Phase 7 resource mapping, not new source code.

```ts
type Timestamp = string;
type Image = { id: number; url: string; alt_text: string; width: number; height: number };
type Seo = { title: string | null; description: string | null };
type CategoryRef = { id: number; name: string; slug: string; path: string };
type Price = {
  type: 'fixed' | 'starting_from' | 'contact_us';
  amount: string | null;
  currency: 'INR';
  unit: string | null;
  note: string | null;
};
type Category = CategoryRef & {
  description: string; icon_key: string | null; image: Image | null;
  is_featured: boolean; sort_order: number; seo: Seo; updated_at: Timestamp;
};
type ServiceSummary = {
  id: number; name: string; slug: string; path: string;
  category: CategoryRef; short_description: string; icon_key: string | null;
  price: Price; turnaround: string | null; is_featured: boolean;
  sort_order: number; seo: Seo; updated_at: Timestamp;
};
type ServiceStep = { id: number; title: string; description: string | null; sort_order: number };
type ServiceDocument = { id: number; name: string; note: string | null; group_name: string | null; sort_order: number };
type Faq = {
  id: number; question: string; answer: string;
  category: CategoryRef | null;
  service: { id: number; name: string; path: string } | null;
  sort_order: number;
};
type ServiceDetail = ServiceSummary & {
  description: string; steps: ServiceStep[]; required_documents: ServiceDocument[];
  faqs: Faq[]; related_services: ServiceSummary[];
};
type BlogSummary = {
  id: number; title: string; slug: string; path: string; excerpt: string;
  author_name: string; featured_image: Image | null; published_at: Timestamp;
  seo: Seo; updated_at: Timestamp;
};
type BlogDetail = BlogSummary & {
  content: string; related_services: ServiceSummary[]; related_posts: BlogSummary[];
};
type LegalPage = {
  slug: 'privacy-policy' | 'terms-and-conditions' | 'disclaimer';
  title: string; content: string; path: string; version: number;
  seo: Seo; updated_at: Timestamp;
};
type TextBlock = { title: string; description: string };
type FixedPage = 'home' | 'services' | 'about' | 'contact' | 'blog' | 'faqs';
type PublicSettings = {
  site_name: string; tagline: string; logo: Image | null; favicon: Image | null;
  is_demo: boolean; phones: string[]; whatsapp_number: string | null;
  email: string | null; address: string | null; working_hours: string | null;
  map_url: string | null; social_links: { label: string; url: string }[];
  hero_headline: string; hero_description: string; hero_trust_items: string[]; home_steps: TextBlock[];
  statistics: { value: string; label: string }[];
  testimonials: { quote: string; display_name: string; role: string; rating: number }[];
  about_story: string; about_mission: string; about_values: TextBlock[];
  team: { display_name: string; role: string; description: string }[];
  credentials: string[]; footer_text: string; disclaimer_text: string;
  default_title_template: string; default_meta_description: string;
  default_share_image: Image | null; page_seo: Record<FixedPage, Seo>;
  allow_indexing: boolean; sitemap_enabled: boolean;
  privacy_policy_version: number; updated_at: Timestamp;
};
type SitemapEntry = { path: string; last_modified: Timestamp | null };
```

Image URLs are generated by the server from configured public image storage. Paths are relative canonical website paths, never arbitrary externally supplied redirect URLs. The frontend builds complete canonical URLs from its configured public origin. In demo mode or a non-production environment, crawler indexing is disabled regardless of the editable crawler setting. Legal policy version is read from the privacy page. Public SEO overrides may be null; Next.js applies sensible title/name and description defaults. For sitemap timestamps, use the latest known significant modification across page content and its dependencies (e.g. a service and its ordered children). Omit the XML `lastmod` element when an accurate timestamp cannot be derived; return null in the API entry. `sitemap_enabled=false` yields an empty sitemap collection.

Example service summary (dummy values):

```json
{
  "id": 1,
  "name": "GST Registration",
  "slug": "gst-registration",
  "path": "/services/gst-services/gst-registration",
  "category": { "id": 1, "name": "GST Services", "slug": "gst-services", "path": "/services/gst-services" },
  "short_description": "Dummy service description.",
  "icon_key": null,
  "price": { "type": "starting_from", "amount": "999.00", "currency": "INR", "unit": null, "note": "Dummy fee note." },
  "turnaround": null,
  "is_featured": true,
  "sort_order": 1,
  "seo": { "title": null, "description": null },
  "updated_at": "2026-12-19T00:00:00Z"
}
```

## 4. Guest inquiry contract (Phase 8)

`POST /api/inquiries`

| Field | Type and validation |
| --- | --- |
| `submission_token` | Required UUID, generated once per submission; unique |
| `type` | Required `service`, `callback` or `general` |
| `full_name` | Required string, trimmed length 2–100 |
| `mobile` | Required string, ten digits beginning 6–9, optional `+91` prefix; normalize to `+91` plus ten digits |
| `email` | Optional nullable string, valid email, max 254 |
| `service_id` | Positive integer active service ID; required for `service` and `callback`, optional for `general` |
| `city` | Optional nullable string, max 100 |
| `message` | Plain text up to 1000 characters; required for `general`, optional for other types |
| `source_path` | Required relative path, max 360; `/` for callback, `/contact` for general, matching canonical service path for service inquiry |
| `consent` | Required boolean `true` |
| `privacy_policy_version` | Required positive integer matching current published policy version |
| `website` | Optional honeypot string; must be empty |

Reject extra fields, arrays/objects where scalars are expected, uploads, HTML markup and obvious identity-number patterns in text. Normalize optional empty fields to null. Validate service visibility and source association on the server, using the same catalogue rules as reads. A missing/inactive service or mismatched source yields 422. If policy version has changed, return 409 with code `privacy_policy_changed`; the UI refreshes the policy and requests consent again. Do not trust client-provided service names, status or consent timestamp.

First successful submission stores status `new`, server-generated consent timestamp and service snapshot and returns HTTP 201. Repeated valid payload with the same token returns HTTP 200 and the same success message. If the token matches a different normalized submission, return 409 with code `submission_conflict`. Validate payload shape first, match any existing token against the original normalized fields (before rechecking current service visibility and policy version), then perform dynamic checks on new submissions. Store and validate in a transaction, handle a unique-constraint race by reading the existing record, and revalidate catalogue visibility during creation. Use a new token only after an intentional form edit or successful completion. There is no public endpoint to query inquiry status.

```json
{
  "message": "Thank you. We will contact you shortly."
}
```

Default native Laravel inquiry rate limits are five requests per minute and thirty per hour per trusted source IP, configurable after testing. Return HTTP 429 with a generic retry message. A populated honeypot returns generic 422 without indicating the trap. No email or external messaging is required by the initial workflow. Public requests must work without admin cookies or CSRF token; explicitly separate public middleware from Sanctum's session routes. No personal information is included in any success response.

## 5. Admin authentication (Phase 9)

Use Sanctum's first-party cookie/session flow. Admin browser requests use `credentials: 'include'`, JSON headers and `X-XSRF-TOKEN` on mutations. Frontend reads the decoded `XSRF-TOKEN` cookie after calling the CSRF endpoint. Session and authorization are established by Laravel, with `users.is_admin=true` required for all admin data and mutations. Login has its own throttle; no registration or public reset routes.

| Method and path | Request | Response |
| --- | --- | --- |
| `GET /sanctum/csrf-cookie` (backend origin) | Credentialed request | 204 and CSRF/session cookies |
| `POST /api/admin/login` | `email`, `password` | 200 `{data: AdminUser}`; regenerate session, generic invalid credentials 401 |
| `GET /api/admin/me` | Authenticated, authorized | 200 `{data: AdminUser}` |
| `POST /api/admin/logout` | Authenticated and CSRF-valid | 204; invalidate session and regenerate CSRF token |
| `PATCH /api/admin/password` | `current_password`, `password`, `password_confirmation` | 200 generic success message; verify current password and hash new value, rotate session ID |

`AdminUser` contains `id`, `name`, `email` only. Password changes use a default minimum of 12 characters and framework password validation; no password or hash is returned. Login rate limit defaults to five attempts per minute per normalized email and IP plus twenty per minute per IP. Session lifetime defaults to 120 minutes of inactivity. Administration responses, including authentication, use private no-store caching. API authorization is enforced for all endpoints in sections 6–8. No customers may self-register or authenticate.

## 6. Admin dashboard and catalogue

Authentication middleware and explicit admin authorization protect these routes. Dashboard is Phase 9. Catalogue management is Phase 10. All list endpoints support pagination with optional `q` length 1–100; `q` searches name/title/question appropriate to each module. `is_active`, `is_featured` and state filters are optional exact matches. Responses may include private administration fields for these entities, never password hashes or tokens.

| Method and path | Request / behavior | Response |
| --- | --- | --- |
| `GET /api/admin/dashboard` | Count `new`, total inquiries, effectively active services, published blogs; latest 5 inquiries | Dashboard data below |
| `GET /api/admin/categories` | `q`, `is_active`, `is_featured`; sorted | Category admin list |
| `POST /api/admin/categories` | Category fields | Created category |
| `GET /api/admin/categories/{id}` | Any existing category | Category admin detail |
| `PATCH /api/admin/categories/{id}` | Partial category changes; activate/deactivate, slug edits | Updated category |
| `DELETE /api/admin/categories/{id}` | Require no dependent services/direct FAQs | 204 or 409 |
| `GET /api/admin/services` | `q`, `category_id`, `is_active`, `is_featured`; filter own activation flag | Service admin list |
| `POST /api/admin/services` | Service fields and optionally owned collections | Created service detail |
| `GET /api/admin/services/{id}` | Any existing service | Service admin detail |
| `PATCH /api/admin/services/{id}` | Partial fields and optionally replacement collections | Updated service detail |
| `DELETE /api/admin/services/{id}` | Restrict if inquiries exist; cascade owned content/relations as designed | 204 or 409 |

Dashboard `data` has `{new_inquiries: number, total_inquiries: number, active_services: number, published_blogs: number, latest_inquiries: InquirySummary[]}` using types in section 8. The dashboard count of active services is based on both flags. Latest inquiries are sorted newest first.

### Category and service payloads

Admin category input fields mirror the database columns except IDs/timestamps. Require `name`, `slug`, `description` when creating. Optional `icon_key`, `image_id`, `sort_order`, `is_active`, `is_featured`, `seo_title`, `seo_description`. Slug may be proposed from the name in the UI; Laravel validates syntax, uniqueness and redirect collisions.

Admin service input requires `category_id`, `name`, `slug`, `short_description`, `description` and `price_type` on creation. Additional fields are `icon_key`, `price_amount` (decimal string or null), `price_unit`, `price_note`, `turnaround`, `sort_order`, `is_active`, `is_featured`, `seo_title`, `seo_description`. Existence checks for category and related service IDs permit drafts for management. Public visibility rules still apply to reads. On updates, omitted fields are retained and nullable fields may be explicitly cleared. Validate price type and amount together after merging, including clearing amount/unit for contact-us pricing.

Service detail also accepts these optional collections on POST/PATCH:

| Key | Format |
| --- | --- |
| `steps` | Ordered array of `{id?, title, description?, sort_order}` (max 30) |
| `required_documents` | Ordered array of `{id?, name, note?, group_name?, sort_order}` (max 50) |
| `related_services` | Ordered array of `{service_id, sort_order}` (max 20, distinct, excludes current service) |

If omitted during update, preserve the existing collection. If provided, replace that collection transactionally, retaining existing child IDs where supplied and owned by the service, inserting new items and removing omitted items. Empty arrays clear collections; unknown/unowned child IDs and duplicate IDs are invalid. Verify the entire combined update before committing. Slug and category edits create aliases and check reserved paths in the same transaction. Use 409 for dependent-record delete conflicts with code `has_dependencies`; slug/index conflicts return a 422 field error.

Admin category resources provide the public `Category` shape plus `is_active`, `image_id`, `seo_title`, `seo_description`, `created_at`. Admin service summary/detail provide their public counterparts plus `category_id`, `is_active`, `is_public`, `price_type`, `price_amount`, `price_unit`, `price_note`, `seo_title`, `seo_description`, `created_at`. Its child and related arrays include inactive management relations and use the public step/document shapes; related service entries in admin detail contain `{service_id, name, sort_order, is_public}` and FAQs include their admin fields. Admin data is never filtered using the public publication scopes by default.

## 7. Admin content, settings and media (Phase 10)

### FAQs, blogs and legal pages

| Method and path | Request / behavior | Response |
| --- | --- | --- |
| `GET /api/admin/faqs` | `q`, `is_active`, `category_id`, `service_id`; sorted | FAQ admin list |
| `POST /api/admin/faqs` | FAQ fields | Created FAQ |
| `GET /api/admin/faqs/{id}` | Existing FAQ | FAQ admin detail |
| `PATCH /api/admin/faqs/{id}` | Partial FAQ fields | Updated FAQ |
| `DELETE /api/admin/faqs/{id}` | Confirm in UI | 204 |
| `GET /api/admin/blogs` | `q`, `status`; newest created first | Blog admin list |
| `POST /api/admin/blogs` | Blog fields and optional related services | Created blog |
| `GET /api/admin/blogs/{id}` | Existing draft or published post | Blog admin detail |
| `PATCH /api/admin/blogs/{id}` | Partial blog fields, publish/unpublish, optional related services | Updated blog |
| `DELETE /api/admin/blogs/{id}` | Confirm in UI | 204 |
| `GET /api/admin/legal-pages` | Fixed three rows, optional `q` and pagination | Legal page list |
| `GET /api/admin/legal-pages/{slug}` | Fixed slug | Legal page detail |
| `PATCH /api/admin/legal-pages/{slug}` | Title, content or SEO settings | Updated legal page |

FAQ fields: `question`, `answer` required on creation, `category_id`/`service_id` nullable and mutually exclusive, optional `sort_order`, `is_active`. Text bounds follow the schema. Admin FAQ resources use the public shape plus `category_id`, `service_id` (actual stored FKs, not derived group), `is_active`, `created_at`, `updated_at`. Filter `category_id` matches either direct or derived category association.

Blog fields: `title`, `slug`, `excerpt`, `content`, `author_name` required on creation; optional `featured_image_id`, `status`, `published_at`, `seo_title`, `seo_description`, ordered `related_services` array `{service_id, sort_order}` max 20, with distinct targets. Status defaults to draft; publishing sets a date if absent, rejects a future date, and updates public visibility. When supplied, related services replace that set atomically. Admin blog resources use the public blog shapes with nullable `published_at` and additional `featured_image_id`, `status`, `seo_title`, `seo_description`, `created_at`. Admin detail contains all configured related services (including drafts) as `{service_id, name, sort_order, is_public}`; the public related-post preview is not needed in admin detail.

Legal pages use the public shape plus `id`, `seo_title`, `seo_description`, `created_at` in admin. Update payload fields `title`, `content`, `seo_title`, `seo_description` only, with schema limits. Update version when title or policy text changes. Required legal pages cannot be deleted or renamed.

### Settings and media

| Method and path | Request / behavior | Response |
| --- | --- | --- |
| `GET /api/admin/settings` | Singleton row | Admin settings resource |
| `PATCH /api/admin/settings` | Partial writable settings; validate merged state | Updated settings |
| `GET /api/admin/media` | `q` alt text search, newest first | Media list |
| `POST /api/admin/media` | Multipart `file`, `alt_text` | Created image |
| `GET /api/admin/media/{id}` | Existing image | Image admin detail |
| `PATCH /api/admin/media/{id}` | `alt_text` only | Updated image |
| `DELETE /api/admin/media/{id}` | Only when unreferenced | 204 or 409 |

Settings writable fields are the `site_settings` columns listed in the [schema](../database/DATABASE_SCHEMA.md), excluding `id` and timestamps. JSON keys and bounds follow the documented schema. Omitted fields are preserved, submitted arrays replace their values in order, and submitted `page_seo` entries update only the specified allowed page keys after validating the combined state. Image IDs must exist, and favicon must be PNG. Admin settings include `PublicSettings` fields plus `logo_id`, `favicon_id`, `default_share_image_id`, `created_at`; the public policy version and effective indexing are derived read-only values, while `allow_indexing` in the admin resource shows its configured value. `is_demo` and crawler settings remain safe by default and are changed only with verified content before launch.

Admin media responses contain `Image` fields, `mime_type`, `size_bytes`, `created_at`, `updated_at`. Upload validates actual JPEG/PNG/WebP type, max 2 MiB, dimensions 1–4096 each, and alt-text length up to 200. Favicon use is restricted to PNG. Backend generates file path and public URL. To replace an image, upload the replacement, update its owning resource, then delete the old image if unreferenced. Return 409 on referenced image deletion. No upload destination or path is accepted from the client.

### Common content validation and mutations

All writable fields follow schema lengths, required/nullable rules and enum constraints. Accept only documented keys and safe text. Bound `TEXT` fields submitted by admins to 20,000 characters for descriptions/answers/about text and 100,000 for blog/legal content. Enforce URL schemes, known icon keys, FK ownership, ordered-array bounds, duplicate prevention and slug syntax. Use 422 for validation errors even on partial writes. On create, return 201; on PATCH, return 200. Mutation responses contain the committed resource. Serialize public-path edits according to the database design to avoid duplicate canonical or historical paths.

## 8. Admin inquiries (Phase 10)

| Method and path | Request / behavior | Response |
| --- | --- | --- |
| `GET /api/admin/inquiries` | `q` name or mobile, `status`, `service_id`, `date_from`, `date_to`; newest first | `InquirySummary[]`, paginated |
| `GET /api/admin/inquiries/{id}` | Existing inquiry with submitted values and consent | `InquiryDetail` |
| `PATCH /api/admin/inquiries/{id}/status` | `{status: InquiryStatus}` | Updated inquiry detail |
| `GET /api/admin/inquiries/{id}/notes` | Notes oldest first, paginated | `InquiryNote[]` |
| `POST /api/admin/inquiries/{id}/notes` | `{body: string}` required, trimmed 1–2000 plain-text chars | Created note |

Admin `q` supports case-insensitive name substring and mobile search (normalize an exact valid phone; allow literal partial digits). Status matches documented enum. Date filters are inclusive calendar dates in `Asia/Kolkata`, format `YYYY-MM-DD`; convert to a bounded UTC interval for queries. Reject a reversed date range. The source path and service snapshot are immutable. Status updates follow the transition map in the database design, with 409 `invalid_status_transition` on disallowed transitions. Notes derive author from the current admin session. Reject identity-number patterns in internal notes as well. The admin UI creates `tel:` and `wa.me` links using the stored normalized contact number and escapes display data.

```ts
type InquiryStatus = 'new' | 'contacted' | 'in_progress' | 'completed' | 'closed';
type InquirySummary = {
  id: number; type: 'service' | 'callback' | 'general'; full_name: string;
  mobile: string; service_id: number | null; service_name: string | null;
  status: InquiryStatus; created_at: Timestamp;
};
type InquiryDetail = InquirySummary & {
  email: string | null; city: string | null; message: string | null;
  source_path: string; consent_at: Timestamp; privacy_policy_version: number;
  status_changed_at: Timestamp; updated_at: Timestamp;
};
type InquiryNote = {
  id: number; body: string; author: { id: number; name: string };
  created_at: Timestamp;
};
```

The inquiry detail screen requests its notes collection independently. Never return submission tokens to the admin frontend. Inquiry creation is public only through the validated guest endpoint; the admin panel can change the status and append notes. No ordinary admin deletion, record export or customer-facing tracking endpoint is included in V1.0.

## 9. Contract acceptance checks by phase

| Phase | Required behavior |
| --- | --- |
| 6 | Typed dummy provider supplies every public resource shape, responsive routes, simulated form validation and states |
| 7 | Public resources return only visible content; filters, sorting, pagination, price types, related content, redirects and sitemap produce correct results |
| 8 | All form variants persist valid consented inquiries, reject invalid fields/private identifiers, handle duplicate retries, throttle abuse, retain client inputs on error and show success after commit |
| 9 | Valid admin session required, non-admin users denied, CSRF and session expiration handled, login throttled, dashboard summaries correct |
| 10 | All management endpoints authorize access, validate relationships, persist atomic mutations, protect referenced records, update canonical routes and expose correct content changes; inquiry statuses and notes remain private |
| 11 | Complete API/website regression, security, failure and concurrency checks, plus browser and performance validation |

Implementation and tests belong to the corresponding approved phase.
