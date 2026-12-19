# Phase 6 — Public Website UI Development

| Field | Value |
| --- | --- |
| Project | Prachaar (CSC) |
| Date | 2026-12-19 |
| Status | Implemented with dummy/default data; awaiting owner review |
| Design baseline | Approved Phase 3 visual direction and Phase 4 public resource contract |

## Implemented public routes

| Route | Features |
| --- | --- |
| `/` | Hero, demonstration callback form, sample stats, featured business/citizen services, categories, process, testimonials, blog preview, FAQs and CTA |
| `/services` | Category/featured filters and service-name search using URL parameters |
| `/services/[category]` | Five generated category pages |
| `/services/[category]/[service]` | Thirteen generated service details with price, checklist, steps, FAQ, related services and locked service inquiry |
| `/about` | Sample company story, mission, values, figures and team |
| `/contact` | Placeholder contact details, map placeholder and general inquiry form |
| `/blog`, `/blog/[slug]` | Paginated list and three article detail pages |
| `/faqs` | Group filtering and accessible FAQ accordions |
| `/privacy-policy`, `/terms-and-conditions`, `/disclaimer` | Sample legal content and update dates |
| `/sitemap.xml`, `/robots.txt` | Canonical public route listing and demo crawling restrictions |
| Missing/error/loading routes | Friendly empty, error, 404 and skeleton states |

## Implementation

- `frontend/src/data/dummy/fixtures.json` (moved in Phase 8 to `backend/database/seeders/data/dummy-content.json`; the frontend now reads the API) contained settings, catalogue, sample pricing and service details, FAQs, articles and legal pages. `src/types/content.ts` defines Phase 4 response types and `src/lib/content.ts` exposes typed content reads with relationship mapping.
- Public pages use App Router server components where appropriate; mobile navigation, demonstration forms and Framer Motion reveals are client components. The layout uses the approved indigo, navy, saffron and teal design, Geist typography, responsive card grids, and in-project SVG icons.
- The forms implement required-field validation, Indian mobile format, consent, optional contact fields, service selection, a honeypot, identity-number/plain-text checks, progress and success/error feedback. Forms remain disabled until hydration and never send or retain entered information. Successful submissions are explicitly identified as demonstrations.
- Contact destinations remain placeholders and telephone/WhatsApp actions are inactive while dummy mode is enabled. Prices and statistics are illustrative; legal copy requires review before launch. Canonical metadata, sitemap and breadcrumb structured data are available, with demo noindex and blocked robots. Business-specific structured claims await verified business content.
- The existing Laravel health endpoint and database foundation continue to exist. Public API integration, storage of inquiries, admin functionality and real content are assigned to later phases.

## Verification

- `npm run lint` passed.
- `npm run build` passed including TypeScript and generated static/partially prerendered routes.
- HTTP smoke check passed for all 32 public page and SEO endpoint URLs represented in the fixture catalogue.
- Chrome browser checks passed for callback, service inquiry and general inquiry demonstration submissions, required-field validation, GST search, FAQ filtering and disclosure, blog pagination, mobile menu and unknown service page.
- Homepage and detail were visually inspected at desktop and 390 px mobile widths. Homepage, service detail and contact page had no horizontal overflow at 390 px or 320 px. No uncaught browser exceptions were reported by the checks.
- The custom not-found view renders for invalid service paths. With the existing Next.js Cache Components/streaming setup, the first streamed response for an unknown dynamic path can carry HTTP 200 with noindex; this was observed during validation. Review strict 404 status behavior during integrated routing and Phase 11 SEO checks.

## Owner review

Review at `http://localhost:3000` when the frontend is running (`npm run dev` from `frontend/`). Phase 7 begins only on owner approval.
