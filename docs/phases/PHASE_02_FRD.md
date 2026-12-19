# Phase 2 — Functional Requirements Document (FRD)

| Field | Value |
| --- | --- |
| Project | Prachaar (codename CSC) — Common Service Centre and Business Documentation Website |
| Phase | 2 — Functional Requirements and Workflows |
| Version | 1.0 (approved working requirements) |
| Date | 2026-12-19 |
| Based on | `PHASE_01_BRD.md` (BRD requirement IDs referenced as BR-n) |
| Status | **Approved by owner on 2026-12-19 with dummy and default data** |

The owner approved the functional scope with dummy business data and the documented defaults. Items marked **[TBC]** identify real business information, launch decisions or technical details to be resolved by the [Phase 4 specification](PHASE_04_ARCHITECTURE_DATABASE_API.md).

This document defines *what the system does*. Screens/layout belong to Phase 3; data model and API design belong to Phase 4. Field lists below are functional needs, not final database columns.

---

## 1. Users and roles
| Role | Description | Access |
| --- | --- | --- |
| Visitor | Anyone browsing the public website (no account) | Public pages, inquiry forms |
| Admin | Authorised company staff | Admin panel (all modules) |

V1.0 has a single Admin role **[TBC: more roles]**. There are no customer accounts.

## 2. Public website — functional requirements

### 2.1 Global elements (all pages)
| ID | Requirement | BRD |
| --- | --- | --- |
| PUB-1 | Header with logo, main navigation (Home, Services, About, Blog, FAQ, Contact) and a prominent call button | BR-5 |
| PUB-2 | Services navigation highlights **GST & Business Registration** categories | BR-2 |
| PUB-3 | Footer with contact details, quick links, service categories, legal links and a disclaimer line | BR-10 |
| PUB-4 | Floating/persistent "Call" and "WhatsApp" actions on mobile (`tel:` and `https://wa.me/` links only, no API) | BR-5 |
| PUB-5 | Contact details, logo and social links come from managed website settings, not hardcoded | BR-12 |
| PUB-6 | Responsive layout (mobile first), accessible (keyboard, contrast, alt text) | BR-7 |
| PUB-7 | Friendly 404 and error pages with links back to Home and Services | — |

### 2.2 Homepage
| ID | Requirement |
| --- | --- |
| HOME-1 | Hero section with headline, short value statement and primary actions (View services, Call, WhatsApp) |
| HOME-2 | Featured section for GST and business registration services (GST registration, returns, correction, MSME, FSSAI, shop registration, trade licence) |
| HOME-3 | Service category grid linking to category pages |
| HOME-4 | "How it works" (inquire → we guide on documents → we process → done) — wording **[TBC]** |
| HOME-5 | Trust section (about summary, experience, registrations) **[TBC content]** |
| HOME-6 | Latest blog posts (up to 3) and top FAQs |
| HOME-7 | Call-to-action section with general contact form link |

### 2.3 Service categories
| ID | Requirement |
| --- | --- |
| CAT-1 | A categories listing page shows all active categories with name, short description and icon/image |
| CAT-2 | A category page lists all active services in that category with name, short description and starting price (if set) |
| CAT-3 | Categories and services have a display order and can be marked featured/active/inactive |
| CAT-4 | Inactive items never appear publicly and return "not found" |

Initial categories (editable): Citizen Documentation (Aadhaar, PAN, Voter ID, Ration Card), Travel (Railway Tickets), GST Services, Business Registration (Shop, Trade Licence, MSME, FSSAI), Other Government Services. **[TBC final list]**

### 2.4 Service detail page
| ID | Requirement | BRD |
| --- | --- | --- |
| SVC-1 | Shows name, short and detailed description, and process steps | BR-3 |
| SVC-2 | Shows pricing: fixed price, "starting from", or "contact us" per service; notes such as "government fees extra" **[TBC]** | BR-3 |
| SVC-3 | Shows required documents as a checklist (applicant-type grouping optional, e.g. individual vs. business) | BR-3 |
| SVC-4 | Shows expected turnaround time (optional field) **[TBC]** | — |
| SVC-5 | Shows service-specific FAQs | BR-9 |
| SVC-6 | Contains the service-specific inquiry form (section 2.6) with the service pre-selected | BR-4 |
| SVC-7 | Call and WhatsApp buttons; the WhatsApp link pre-fills text naming the service | BR-5 |
| SVC-8 | Related services section | — |
| SVC-9 | Disclaimer note that this is an assistance service and not an official government website | BR-10 |
| SVC-10 | Unique SEO title, meta description, canonical URL, structured data and clean slug URL | BR-8 |

### 2.5 About, contact and static content
| ID | Requirement |
| --- | --- |
| ABT-1 | About page: company story, mission, services overview, team/credentials **[TBC content]** |
| CON-1 | Contact page: phone, WhatsApp, email, address, working hours, optional map link, and the general contact form |
| LEG-1 | Privacy Policy, Terms and Conditions, Disclaimer pages with admin-editable content and "last updated" date |

### 2.6 Inquiry forms
Two forms share the same behaviour: **Service inquiry** (on service pages) and **General contact** (contact page).

**Fields**
| Field | Service inquiry | General contact | Rules |
| --- | --- | --- | --- |
| Full name | Required | Required | 2–100 chars |
| Mobile number | Required | Required | Valid Indian 10-digit mobile (+91 optional) |
| Email | Optional | Optional | Valid email format |
| Service | Pre-selected, locked (or dropdown) | Optional dropdown | Must be an active service |
| City/location | Optional | Optional | Max 100 chars |
| Message | Optional (max 1000) | Required (max 1000) | Plain text, no HTML |
| Consent checkbox | Required | Required | Agrees to be contacted and to the Privacy Policy |

**Rules**
| ID | Requirement | BRD |
| --- | --- | --- |
| INQ-1 | Forms must **not** ask for Aadhaar, PAN or any identity numbers or files; helper text tells users not to enter them | BR-13 |
| INQ-2 | Validation runs on the client (immediate feedback) and on the server (authoritative) | — |
| INQ-3 | On success show a confirmation message ("We will contact you shortly") with the call/WhatsApp options; the form resets | BR-4 |
| INQ-4 | On failure show clear field errors or a retry message; entered data is kept | — |
| INQ-5 | Spam protection without third-party services: hidden honeypot field and server-side rate limiting per IP | — |
| INQ-6 | Each submission is stored with timestamp, source page and status "New" | BR-6 |
| INQ-7 | Prevent double submission (disable button while sending) | — |
| INQ-8 | Optional email notification to staff **[TBC]** (BR-14) | BR-14 |

### 2.7 Blog
| ID | Requirement |
| --- | --- |
| BLG-1 | Blog listing with title, excerpt, image, date; paginated |
| BLG-2 | Blog post page with title, content, author/date, related services and share-free clean layout |
| BLG-3 | Optional blog categories/tags **[TBC]**; only published posts are public; scheduled publishing is not required |
| BLG-4 | Per-post SEO title, description and slug |

### 2.8 FAQs
| ID | Requirement |
| --- | --- |
| FAQ-1 | FAQ page groups questions by category/general and uses an accordion |
| FAQ-2 | FAQs can be linked to a service and appear on that service page |
| FAQ-3 | FAQPage structured data for SEO |

### 2.9 Search and SEO
| ID | Requirement | BRD |
| --- | --- | --- |
| SEO-1 | Each dynamic page has editable title, meta description and slug, with sensible auto-defaults | BR-8 |
| SEO-2 | `sitemap.xml` and `robots.txt` generated from active content | BR-8 |
| SEO-3 | Open Graph tags and canonical URLs | BR-8 |
| SEO-4 | LocalBusiness/Organization structured data from website settings | BR-8 |
| SEO-5 | Simple service search on the Services page (name filter). Full-site search is **not** in V1.0 | — |

## 3. Admin panel — functional requirements

### 3.1 Authentication (Priority 2)
| ID | Requirement | BRD |
| --- | --- | --- |
| ADM-1 | Email + password login; only admin accounts can log in | BR-11 |
| ADM-2 | Secure session via Laravel Sanctum SPA authentication; logout; session expiry | BR-11 |
| ADM-3 | Login throttling after repeated failures | BR-11 |
| ADM-4 | Admin can change their own password; password reset by email is **[TBC]** (needs mail setup) | — |
| ADM-5 | No public registration. Admin accounts are created by a seeder/command, not self-service | BR-11 |
| ADM-6 | All admin routes and APIs reject unauthenticated access | BR-11 |

### 3.2 Dashboard
| ID | Requirement |
| --- | --- |
| DSH-1 | Summary counts: new inquiries, total inquiries, active services, published blogs |
| DSH-2 | Latest inquiries list with quick link to details |
| DSH-3 | Quick links to common tasks (add service, add blog) |

### 3.3 Content management modules
All modules support list (with search and pagination), create, edit, delete (with confirmation) and active/inactive toggle where relevant. Validation errors are shown beside fields. Dangerous deletes (e.g. a category with services) are blocked or require reassigning.

| Module | Functions | BRD |
| --- | --- | --- |
| Service categories | Name, slug, description, icon/image, order, featured, active, SEO fields | BR-12 |
| Services | Category, name, slug, short/detailed description, process steps, price type and amount, price note, turnaround, featured, order, active, SEO fields, related services | BR-12 |
| Pricing | Edited within the service (price type: fixed / starting from / contact us; amount; note) | BR-12 |
| Required documents | Ordered checklist per service; each item has name and optional note; optional group (e.g. Individual / Business) | BR-12 |
| FAQs | Question, answer, optional service link, category, order, active | BR-12 |
| Blogs | Title, slug, excerpt, content (rich text **[TBC]**; default: simple formatted text), featured image, status (draft/published), publish date, SEO fields | BR-12 |
| Website settings | Site name, tagline, logo, favicon, default SEO text, footer text, social links | BR-12 |
| Contact information | Phone(s), WhatsApp number, email, address, working hours, map link | BR-12 |
| SEO settings | Default title template, default meta description, default share image, robots/sitemap options | BR-12 |
| Legal pages | Edit Privacy Policy, Terms, Disclaimer content | BR-10 |

Image uploads in the admin are limited to site content images (logo, category/blog images). Customer document uploads remain excluded. Allowed types and size limits are defined in Phase 4.

### 3.4 Inquiry management
| ID | Requirement | BRD |
| --- | --- | --- |
| INQM-1 | List inquiries newest first, with filters (status, service, date range) and search by name/phone | BR-6 |
| INQM-2 | Inquiry detail view showing all submitted data and source | BR-6 |
| INQM-3 | Status workflow: New → Contacted → In Progress → Completed / Closed | BR-6 |
| INQM-4 | Admin can add internal notes (not visible to customers) | BR-6 |
| INQM-5 | One-tap call and WhatsApp links from an inquiry | BR-5 |
| INQM-6 | Export to CSV is **[TBC]** (default: not in V1.0) | — |
| INQM-7 | Inquiry deletion is restricted; closing is preferred. Retention period **[TBC]** | — |

## 4. Key workflows

### 4.1 Visitor → inquiry
1. Visitor lands on the Home page or from search.
2. Browses to a category → service page (reads price and required documents).
3. Fills the service inquiry form (or taps Call/WhatsApp).
4. System validates, stores the inquiry as "New" and shows confirmation.
5. (Optional) System notifies staff **[TBC]**.
6. Staff see it on the dashboard, contact the customer, and update the status. Processing happens manually outside the website.

### 4.2 Admin inquiry handling
Login → Dashboard shows New inquiries → open inquiry → call/WhatsApp customer → set status to Contacted → add notes → later set In Progress → Completed/Closed.

### 4.3 Admin publishes or updates a service
Login → Services → Add/Edit → fill details, price, required documents, SEO → set Active → change appears on the public site (no developer needed).

### 4.4 Admin publishes a blog post
Login → Blogs → New → write content, add SEO → save as Draft → Publish → appears on Blog listing and sitemap.

## 5. Business rules
1. Only **active** categories, services, FAQs and **published** blogs are public.
2. Price display depends on price type; "contact us" shows no amount.
3. A service belongs to exactly one category.
4. Slugs are unique and URL-safe; changing a slug should preserve or redirect the old URL **[TBC approach in Phase 4]**.
5. No identity numbers or identity documents are collected anywhere.
6. Inquiry data is visible only to authenticated admins.
7. Phone/WhatsApp numbers displayed everywhere come from the single contact settings.

## 6. Non-functional requirements
| Area | Requirement |
| --- | --- |
| Performance | Public pages load fast on 4G mobile; target Largest Contentful Paint under 2.5 s; images optimised |
| Security | HTTPS in production; server-side validation; CSRF/XSS/SQL-injection protection via framework defaults; admin-only Sanctum; rate limiting on forms and login; no secrets in code; `APP_DEBUG=false` in production |
| Privacy | Collect minimum personal data; consent captured; privacy policy published |
| SEO | Server-rendered public pages, semantic HTML, sitemap, structured data |
| Accessibility | WCAG 2.1 AA as a goal: labels, focus states, contrast, keyboard navigation |
| Compatibility | Latest Chrome, Edge, Firefox, Safari; Android and iOS mobile browsers |
| Responsiveness | 320 px mobile up to large desktop |
| Reliability | Friendly error pages; inquiry failures never lose user-entered data on screen; regular database backups in production (Phase 12) |
| Maintainability | Documented API and standards (`DEVELOPMENT_STANDARDS.md`); modular Laravel code |
| Localisation | English for V1.0; structure should not block adding Hindi/regional later **[TBC]** |

## 7. Public URL map (proposed)
| URL | Page |
| --- | --- |
| `/` | Home |
| `/about` | About us |
| `/services` | All categories and services |
| `/services/[category]` | Category page |
| `/services/[category]/[service]` | Service detail *(final URL pattern decided in Phase 3/4)* |
| `/blog`, `/blog/[slug]` | Blog list, post |
| `/faqs` | FAQs |
| `/contact` | Contact and general form |
| `/privacy-policy`, `/terms-and-conditions`, `/disclaimer` | Legal pages |
| `/admin/...` | Admin panel (Phases 9–10) |

## 8. Out of scope (reaffirmed)
Customer login/registration/dashboard, online applications, application tracking, document uploads from customers, payment gateway, government API integrations, WhatsApp API, wallet/franchise management, full-site search, multi-language content (unless confirmed), comments on blogs, newsletter.

## 9. Acceptance criteria (summary)
- A visitor can reach any service's page, see price and documents, and submit an inquiry that appears in the admin panel.
- Every inquiry form rejects invalid input and never requests identity numbers or files.
- GST and business registration services are reachable from the homepage and the main navigation.
- An admin can add or edit a service, its price and required documents, and the change shows publicly.
- Unauthenticated users cannot access any admin page or admin API.
- Inactive/draft content is never publicly visible.
- All public pages have unique SEO metadata and appear in the sitemap.

## 10. Dependencies and open items
- Answers to BRD section 13 (company details, services, pricing approach, languages, notifications, roles, hosting).
- New decisions raised here: email notification for inquiries, password reset by email, blog rich-text editing, CSV export, inquiry retention period, URL pattern/redirect strategy.

## 11. Approval
| Name | Role | Decision | Date |
| --- | --- | --- | --- |
| Owner | Business owner | Approved with dummy and default data | 2026-12-19 |
