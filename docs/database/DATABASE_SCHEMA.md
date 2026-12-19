# Database Schema — Prachaar V1.0

Part of [Phase 4](../phases/PHASE_04_ARCHITECTURE_DATABASE_API.md). This is the accepted MySQL design, with existing framework tables retained. Business migrations begin in their assigned implementation phases.

## 1. Conventions

- MySQL 8.x, InnoDB, `utf8mb4`, consistent case-insensitive collation compatible with local MariaDB. Store timestamps in UTC; display business dates in Asia/Kolkata. Use Laravel migrations and Eloquent.
- `id` denotes an unsigned BIGINT primary key with auto-increment, and foreign IDs use the same type. Entity tables have `created_at` and `updated_at` timestamps unless explicitly stated otherwise. Required fields are non-null unless marked nullable.
- Use `VARCHAR(n)`, `TEXT`, `MEDIUMTEXT`, `DECIMAL`, unsigned integers, booleans and JSON. Validate string enum values and cross-field invariants server-side. Foreign keys, unique indexes and transactions protect relational integrity; use portable constraints where appropriate for both target and local engines.
- Slugs are lowercase ASCII, hyphen-separated URL segments, at most 120 characters. Use stable numeric primary keys for associations and user-facing slugs for public paths.
- `sort_order` is unsigned INT default 0. Ordered collections sort ascending by `sort_order`, then `id`. `is_active` and `is_featured` are booleans default false. New catalogue content must be explicitly activated.
- Reusable resource SEO fields are nullable `seo_title VARCHAR(160)` and `seo_description VARCHAR(320)`; canonical paths are derived. Prices use exact decimal values and currency INR.

## 2. Entity relationship diagram

```mermaid
erDiagram
    SERVICE_CATEGORIES ||--o{ SERVICES : contains
    SERVICES ||--o{ SERVICE_STEPS : has
    SERVICES ||--o{ SERVICE_DOCUMENTS : lists
    SERVICES ||--o{ RELATED_SERVICES : source
    SERVICES ||--o{ RELATED_SERVICES : target
    SERVICE_CATEGORIES o|--o{ FAQS : groups
    SERVICES o|--o{ FAQS : answers
    BLOG_POSTS ||--o{ BLOG_POST_SERVICE : links
    SERVICES ||--o{ BLOG_POST_SERVICE : referenced
    MEDIA_ASSETS o|--o{ SERVICE_CATEGORIES : image
    MEDIA_ASSETS o|--o{ BLOG_POSTS : image
    MEDIA_ASSETS o|--o{ SITE_SETTINGS : logo_favicon_share
    SERVICES o|--o{ INQUIRIES : requested
    INQUIRIES ||--o{ INQUIRY_NOTES : has
    USERS ||--o{ INQUIRY_NOTES : author
    SERVICE_CATEGORIES o|--o{ URL_REDIRECTS : category_target
    SERVICES o|--o{ URL_REDIRECTS : service_target
    BLOG_POSTS o|--o{ URL_REDIRECTS : blog_target
```

`site_settings` is a singleton. `legal_pages` contains the three fixed legal pages. Each URL redirect has exactly one target relationship. An FAQ may be general, category-specific or service-specific.

## 3. Existing framework entities

Keep the existing `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` and `personal_access_tokens` tables supplied by Laravel and Sanctum. File sessions/cache and synchronous queue remain the configured runtime defaults. Phase 9 adds `users.is_admin BOOLEAN DEFAULT FALSE` and uses the existing unique email, password hash and remember-token fields. Only explicitly provisioned `is_admin=true` users may access admin operations. Ordinary scaffold users receive no admin access. Provision admins through a controlled command with an individually supplied password; never store seeded credentials. Disable admin password reset email until approved.

## 4. Catalogue (Phase 7)

### `service_categories`

| Column | Type and rules |
| --- | --- |
| id | PK |
| name | VARCHAR(120) |
| slug | VARCHAR(120), unique |
| description | TEXT, plain text |
| icon_key | VARCHAR(40), nullable; approved in-project icon key |
| image_id | FK `media_assets.id`, nullable |
| sort_order, is_active, is_featured | Standard fields |
| seo_title, seo_description | Standard SEO fields |

Indexes: unique `slug`; `(is_active, sort_order, id)`, `(is_active, is_featured, sort_order, id)`. Image deletion restricted while referenced. Category removal is restricted while it has services or directly linked FAQs; reassign or remove dependencies, or deactivate the category. Deactivation hides all its services without changing each service's own activation flag.

### `services`

| Column | Type and rules |
| --- | --- |
| id | PK |
| category_id | FK `service_categories.id`, required, restrict delete |
| name | VARCHAR(120) |
| slug | VARCHAR(120); unique within category |
| short_description | VARCHAR(500) |
| description | MEDIUMTEXT; plain text |
| icon_key | VARCHAR(40), nullable; approved icon key |
| price_type | VARCHAR(20), `fixed`, `starting_from`, `contact_us`; default `contact_us` |
| price_amount | DECIMAL(10,2), nullable; nonnegative, required for fixed/starting_from |
| price_unit | VARCHAR(40), nullable, e.g. `per return` |
| price_note | VARCHAR(500), nullable, e.g. government fees note |
| turnaround | VARCHAR(120), nullable |
| sort_order, is_active, is_featured | Standard fields |
| seo_title, seo_description | Standard SEO fields |

Indexes: unique `(category_id, slug)`; `(category_id, is_active, sort_order, id)`; `(is_active, is_featured, sort_order, id)`. A service is public only when both its own and its category's active flags are true. `contact_us` requires amount and unit null. Restrict service removal if inquiries refer to it; delete owned steps, documents, service-specific FAQs, relation rows and redirects by cascade when removal is allowed. Prefer deactivation to preserve history.

### `service_steps`

| Column | Type and rules |
| --- | --- |
| id | PK |
| service_id | FK `services.id`, cascade delete |
| title | VARCHAR(120) |
| description | TEXT, nullable |
| sort_order | Standard order |

Index `(service_id, sort_order, id)`; the service owns these ordered process steps.

### `service_documents`

| Column | Type and rules |
| --- | --- |
| id | PK |
| service_id | FK `services.id`, cascade delete |
| name | VARCHAR(160) |
| note | VARCHAR(500), nullable |
| group_name | VARCHAR(100), nullable; human-readable applicant grouping |
| sort_order | Standard order |

Index `(service_id, sort_order, id)`. This table stores checklist labels, never customer documents, identification numbers or files.

### `related_services`

| Column | Type and rules |
| --- | --- |
| service_id | FK `services.id`, cascade delete |
| related_service_id | FK `services.id`, cascade delete |
| sort_order | Standard order |

Composite PK `(service_id, related_service_id)`, index `(service_id, sort_order, related_service_id)` and reverse index `(related_service_id)`. No timestamps. A service cannot relate to itself. The relation is directed and the selected targets must be public to appear on a public detail page.

## 5. Content and settings (Phase 7)

### `media_assets`

| Column | Type and rules |
| --- | --- |
| id | PK |
| path | VARCHAR(255), unique; generated relative storage path |
| mime_type | VARCHAR(50), `image/jpeg`, `image/png`, `image/webp` |
| size_bytes | Unsigned INT, positive, max 2 MiB |
| width, height | Unsigned INT, positive, max 4096 each |
| alt_text | VARCHAR(200), plain text |

Use Laravel public storage for site image files and the database for their metadata. Category/blog and settings image references restrict deletion until detached. Admin content uploads are introduced in Phase 10. Decorative image alt text may be empty; informative images require meaningful alt text. Favicon uses PNG. Write uploads to generated paths, remove an uploaded file if its record cannot be committed, and when permitted delete a media record before removing the unreferenced file; recover any orphan files through maintenance. Dummy fixture image assets are optional, local and validated by the seed importer.

### `faqs`

| Column | Type and rules |
| --- | --- |
| id | PK |
| category_id | FK `service_categories.id`, nullable, restrict delete |
| service_id | FK `services.id`, nullable, cascade delete |
| question | VARCHAR(255) |
| answer | TEXT, plain text |
| sort_order, is_active | Standard fields |

Allow exactly one of `category_id` or `service_id`, or both null for general FAQs. A service-specific FAQ derives its grouping category from its service. Public visibility requires `is_active` and any associated category/service to be public. Indexes `(is_active, sort_order, id)`, `(category_id, is_active, sort_order, id)`, `(service_id, is_active, sort_order, id)`.

### `blog_posts`

| Column | Type and rules |
| --- | --- |
| id | PK |
| title | VARCHAR(200) |
| slug | VARCHAR(120), unique |
| excerpt | VARCHAR(600) |
| content | MEDIUMTEXT, plain text with paragraphs |
| author_name | VARCHAR(120), displayed byline, e.g. Prachaar |
| featured_image_id | FK `media_assets.id`, nullable, restrict delete |
| status | VARCHAR(20), `draft` or `published`, default `draft` |
| published_at | Timestamp, nullable; required at publication, not in future |
| seo_title, seo_description | Standard SEO fields |

Indexes unique `slug` and `(status, published_at, id)`. Public posts must be published and have a publication date at or before the current time. Publish explicitly and set publication date if absent; changing to draft hides the article. Deleting a blog cascades its related service links and redirects.

### `blog_post_service`

| Column | Type and rules |
| --- | --- |
| blog_post_id | FK `blog_posts.id`, cascade delete |
| service_id | FK `services.id`, cascade delete |
| sort_order | Standard order |

Composite PK `(blog_post_id, service_id)`, index `(blog_post_id, sort_order, service_id)` and reverse index `(service_id)`. No timestamps. Public mapping filters inactive services and categories.

### `legal_pages`

| Column | Type and rules |
| --- | --- |
| id | PK |
| slug | VARCHAR(120), unique, one of `privacy-policy`, `terms-and-conditions`, `disclaimer` |
| title | VARCHAR(160) |
| content | MEDIUMTEXT, plain text |
| version | Unsigned INT, default 1; increment when title or content changes |
| seo_title, seo_description | Standard SEO fields |

Seed one row for each required page. Admin may update content and SEO through the fixed route but cannot delete, create other legal pages or change their slugs. `updated_at` provides the displayed last-updated date. The privacy-policy version identifies the policy accepted during inquiry submission.

### `site_settings`

Singleton row with `id=1`, created during Phase 7. Every settings update operates on this row. Required JSON arrays and objects have explicit seed values (`[]` or the shape defined below); no dynamic arbitrary keys. Contact information, about/home content, SEO and branding live here.

| Column | Type and rules |
| --- | --- |
| id | PK, fixed 1 |
| site_name | VARCHAR(120) |
| tagline | VARCHAR(255) |
| logo_id, favicon_id, default_share_image_id | Nullable FKs `media_assets.id`, restrict delete |
| is_demo | BOOLEAN, default true |
| phones | JSON array of normalized E.164 phone strings (max 3) |
| whatsapp_number | VARCHAR(16), nullable, E.164 |
| email | VARCHAR(254), nullable |
| address | TEXT, nullable |
| working_hours | VARCHAR(255), nullable |
| map_url | VARCHAR(2048), nullable, HTTPS |
| social_links | JSON array of `{label, url}` (max 8; HTTPS) |
| hero_headline | VARCHAR(200) |
| hero_description | VARCHAR(600) |
| hero_trust_items | JSON array of strings (max 3, ordered) |
| home_steps | JSON array of `{title, description}` (max 4, ordered) |
| statistics | JSON array of `{value, label}` (max 4, ordered, displayed only when supplied) |
| testimonials | JSON array of `{quote, display_name, role, rating}` (max 6, ordered, rating integer 1–5) |
| about_story | TEXT |
| about_mission | TEXT |
| about_values | JSON array of `{title, description}` (max 8) |
| team | JSON array of `{display_name, role, description}` (max 12) |
| credentials | JSON array of strings (max 12) |
| footer_text | VARCHAR(500) |
| disclaimer_text | VARCHAR(500) |
| default_title_template | VARCHAR(200), includes `{title}` placeholder |
| default_meta_description | VARCHAR(320) |
| page_seo | JSON object keyed by `home`, `services`, `about`, `contact`, `blog`, `faqs`, each with nullable `{title, description}` |
| allow_indexing | BOOLEAN, default false |
| sitemap_enabled | BOOLEAN, default true |

Field lengths inside JSON: titles/labels/roles/display names and hero trust items at most 120 characters, statistic value at most 40, descriptions/quotes at most 600, credentials at most 255, URLs at most 2048, page SEO title/description at most 160/320. All arrays preserve their order. Enforce type, length, allowed keys, URL scheme and array limits in Form Requests. Do not let staff supply arbitrary HTML or raw crawler directives. While `is_demo` is true, public robots directives remain noindex, contact links are inactive and fabricated content is visibly identified. Site origin and deployment secrets are environment configuration.

## 6. Public routes and redirect history (Phase 7)

### `url_redirects`

| Column | Type and rules |
| --- | --- |
| id | PK |
| source_path | VARCHAR(360), unique; normalized old relative public path |
| category_id | Nullable FK `service_categories.id`, cascade delete |
| service_id | Nullable FK `services.id`, cascade delete |
| blog_post_id | Nullable FK `blog_posts.id`, cascade delete |

Exactly one target FK is required; index all target FKs. Current canonical paths are derived from category and service slugs or blog slug. The row points straight to an entity, so repeated edits resolve directly to the latest location with no chain. Paths remain reserved while their alias exists. Canonical and historical paths must not collide across entities. A historical path belonging to the same target can become canonical again by removing that alias.

On a slug edit or service reassignment, preserve the old path. A category slug edit preserves its old path and old paths for every service in that category. Perform the path change and alias updates atomically. Serialize writes affecting paths by locking the single settings row first, and check candidate canonical and redirect paths within the transaction. Creating content also checks reserved aliases. Reject conflicts with a field error. Resolve aliases only for currently public target entities and return the current canonical relative path. Deleted or inactive targets must yield 404.

## 7. Inquiries (Phase 8) and staff notes (Phase 10, `inquiry_notes` implemented)

### `inquiries`

| Column | Type and rules |
| --- | --- |
| id | PK, admin-only identifier |
| submission_token | CHAR(36), unique UUID supplied by client for retry safety |
| type | VARCHAR(20), `service`, `callback` or `general` |
| full_name | VARCHAR(100) |
| mobile | VARCHAR(13), normalized `+91` plus ten digits |
| email | VARCHAR(254), nullable |
| service_id | Nullable FK `services.id`, restrict delete; required for service/callback |
| service_name | VARCHAR(120), nullable; snapshot of selected service name at submission |
| city | VARCHAR(100), nullable |
| message | TEXT, nullable, max 1000 characters; required for general |
| source_path | VARCHAR(360), normalized canonical relative source page |
| consent_at | Timestamp, required |
| privacy_policy_version | Unsigned INT, required, accepted version |
| status | VARCHAR(20), `new`, `contacted`, `in_progress`, `completed`, `closed`, default `new` |
| status_changed_at | Timestamp, required, initially equal to creation time |

Indexes unique `submission_token`; `(created_at, id)`, `(status, created_at, id)`, `(service_id, created_at, id)`, `(status, status_changed_at)` for retention review and `(mobile)` for normalized phone search. Name substring search is bounded by admin pagination. The service snapshot preserves the original service name across edits. No stored IP, user agent, uploaded files, identity identifiers or customer account FK. The inquiry is saved only when service/source validation, consent and policy version checks pass. Concurrent submissions sharing a token resolve to one row, and replay returns a generic success for the same normalized submitted payload.

Status changes are forward-only: `new → contacted → in_progress → completed`; `new`, `contacted` or `in_progress` may be changed directly to `closed`. Terminal `completed` and `closed` have no further transitions by default. Repeating the current status is harmless and preserves the prior `status_changed_at`. Lock the inquiry row during transition validation and update. Proposed retention baseline is review after 12 months in a terminal status, with an owner-approved restricted operational deletion procedure in Phase 11, including notes and backup retention. Ordinary admin API does not delete or export inquiry records.

### `inquiry_notes`

| Column | Type and rules |
| --- | --- |
| id | PK |
| inquiry_id | FK `inquiries.id`, cascade delete |
| user_id | FK `users.id`, restrict delete |
| body | TEXT, plain text, 1–2000 characters |

Index `(inquiry_id, created_at, id)`. Notes are append-only in the admin interface and visible only to authorized admins. Record the authenticated user ID server-side. Staff accounts remain available for authorship history; do not delete users with notes, disable their admin authorization when needed.

## 8. Migration and seed order

| Phase | Schema change |
| --- | --- |
| 5 | Existing Laravel/Sanctum foundation (already applied) |
| 7 | `media_assets`, `service_categories`, `services`, `service_steps`, `service_documents`, `related_services`, `faqs`, `blog_posts`, `blog_post_service`, `legal_pages`, `site_settings`, `url_redirects` |
| 8 | `inquiries` (implemented) |
| 9 | Add `is_admin` to existing `users` (implemented) |
| 10 | `inquiry_notes` |

Use dependency-safe reverse order for down migrations. Local-only fixture seeding creates media metadata if required, categories, services and owned content, relations, FAQs, blog posts, legal pages and singleton settings. GST and Business Registration are separate featured categories with the initial services specified in the BRD/FRD; no dummy inquiries or fabricated admin credentials are required for the business seed. Do not overwrite edited content when ordinary migrations run. Fresh production initialization creates only the required singleton settings and fixed legal page rows using minimal placeholders with indexing disabled. Replace them with approved real content before making the site public; the local dummy content importer is never used in production.

See [REST API specification](../api/API_SPECIFICATION.md) for the public and admin representations, validation and endpoint mapping.
