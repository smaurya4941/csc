# Phase 4 — System Architecture, Database and API Design

| Field | Value |
| --- | --- |
| Project | Prachaar (CSC) |
| Version | 1.0 — implementation baseline |
| Date | 2026-12-19 |
| Status | Implementation baseline accepted by the owner's instruction to proceed to Phase 6 (2026-12-19) |
| Prerequisites | Phases 1–3 approved by the owner on 2026-12-19 with dummy data and documented defaults |

## 1. Deliverables

The three specifications below define the implementation baseline for the public website and subsequent admin panel. They are intended to be read together.

| Deliverable | Specification |
| --- | --- |
| System architecture | [System architecture and implementation boundaries](../architecture/SYSTEM_ARCHITECTURE.md) |
| Database and relationships | [Logical and physical database design](../database/DATABASE_SCHEMA.md) |
| REST API | [Endpoints, payloads, validation and errors](../api/API_SPECIFICATION.md) |

## 2. Baseline decisions

| Area | Phase 4 default |
| --- | --- |
| Business data | Prachaar; isolated dummy fixtures for contact information, catalogue, content, prices, statistics and testimonials; replace before production |
| Categories | Five initial categories: GST Services, Business Registration, Citizen Documentation, Travel, Other Government Services; GST and Business share prominent navigation and homepage presentation |
| Service URL | `/services/{category-slug}/{service-slug}`; stable redirects when either slug or category association changes |
| Pricing | INR; fixed, starting from or contact us; optional unit and fee note |
| Language | English for V1.0 |
| Homepage callback | Included; service selected, required mobile/name and privacy consent; same inquiry system as other forms |
| Statistics/testimonials/team | Dummy during development; editable as part of website content settings and publish only owner-supplied, verified content |
| Notifications | Stored inquiry and admin dashboard; email notification deferred |
| Administration | Single authorized admin role; accounts provisioned by command; own password change; email password reset deferred |
| Blog and legal content | Plain text with paragraph breaks, no arbitrary HTML; blog categories, tags and scheduled publishing deferred |
| Inquiry export | Deferred; inquiry records available to authorized staff in the eventual admin panel |
| Inquiry retention | Proposed operational default of 12 months after completion/closure, review before production in Phase 11; no public or ordinary admin delete endpoint |
| Content imagery | Native Laravel public file storage for approved site images; no customer files |
| Production environment | Hosting, domain, official contact details, real content, legal wording and registrations supplied by owner before launch |

## 3. Requirements coverage

| Approved requirements | Phase 4 design |
| --- | --- |
| PUB, HOME, ABT, CON, LEG | Settings, managed public content, category/service APIs, legal pages and frontend routes |
| CAT, SVC | Category/service tables, price fields, ordered steps and document lists, related services, publication rules |
| INQ, INQM | Guest inquiry endpoint, server-side validation, consent, status, notes, deduplication and restricted admin API |
| BLG, FAQ | Blog posts, related service links and FAQs; draft/active visibility |
| SEO | Resource metadata, unique slugs, canonical routes, redirects, sitemap and structured data |
| ADM, DSH | Existing users with explicit admin authorization, Sanctum SPA sessions and admin dashboard API |
| Non-functional requirements | Lightweight framework-native architecture, public SSR, secure boundaries, indexes, accessibility and error handling |

## 4. Implementation sequence

| Phase | Implementation from these specifications |
| --- | --- |
| 5 | Foundation already set up early. Review against this design after approval; any necessary foundation corrections belong here. |
| 6 | Build responsive public routes, reusable UI and typed dummy-content provider; simulated inquiry states. |
| 7 | Implement catalogue/content schema, seed dummy content locally and expose public read APIs, including SEO and redirects. |
| 8 | Add inquiry persistence and API, switch frontend content and inquiry calls to Laravel, validate the public milestone. |
| 9 | Implement admin-only authentication, account provisioning, dashboard shell and summary API. |
| 10 | Implement content management, image management and inquiry handling. |
| 11 | Exercise the complete implementation, security, performance and accessibility; confirm operational policies and launch readiness. |
| 12 | Configure production and verified business content, database backups and deployment. |

## 5. Review and completion criteria

- The architecture preserves the approved monorepo, Next.js frontend, Laravel modular monolith and single MySQL database.
- The schema identifies entities, fields, relationships, indexes, ownership and deletion rules for the approved functionality.
- The REST API documentation defines the public and eventual admin contracts, inputs, outputs, pagination, errors and authorization boundaries.
- Website routes, frontend data shapes and backend resources align, allowing dummy data to be replaced by APIs in Phase 8.
- The phase produces design documentation. Migrations, models, business APIs, pages and admin functionality are implemented in their assigned subsequent phases.

| Name | Role | Decision | Date |
| --- | --- | --- | --- |
| Owner | Business owner | Accepted for implementation by instruction to proceed to Phase 6 | 2026-12-19 |
