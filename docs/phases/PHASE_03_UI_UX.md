# Phase 3 — UI/UX Design and Website Structure

| Field | Value |
| --- | --- |
| Project | Prachaar (project codename CSC) |
| Phase | 3 — UI/UX Design and Website Structure |
| Version | 1.0 (approved design direction) |
| Date | 2026-12-19 |
| Based on | `PHASE_02_FRD.md` |
| Status | **Approved by owner on 2026-12-19 with dummy and default data** |

**All content in this phase is dummy placeholder data.** Company name is **Prachaar**; phone, email, address, prices, statistics and testimonials are samples and will be replaced later by the owner. In the build, all of it must live in one replaceable dummy-data layer and, later, in admin-managed settings — never scattered through components.

A visual, clickable design preview (plain HTML/CSS, no libraries, not production code) is in `docs/phases/design-preview/`:
- `index.html` — homepage
- `service.html` — service detail page

Open either file in a browser to review the look.

The owner approved the design direction and sample content. Phase 4 uses separate GST and Business Registration categories with a shared featured presentation, and requires privacy consent on the homepage callback form. The design previews are illustrative; replace the sample contact links and use the approved data contract during Phase 6.

---

## 1. Design goals
1. **Modern and attractive** — bold gradients, generous whitespace, rounded cards, soft shadows, subtle motion.
2. **Trustworthy** — clean, professional, clear pricing, visible contact details, disclaimer.
3. **Conversion-focused** — Call, WhatsApp and inquiry actions visible on every screen.
4. **GST and business first** — featured band right under the hero, highlighted nav item.
5. **Mobile first and fast** — most customers will arrive on phones.
6. **Simple language** — suitable for users with limited digital experience.

## 2. Brand direction (placeholder until owner supplies branding)
- Name: **Prachaar**. Logo: temporary rounded "P" mark with indigo→teal gradient plus wordmark.
- Personality: confident, friendly, professional.
- Tone: short, plain sentences; action verbs.

## 3. Design system

### 3.1 Colours
| Token | Value | Use |
| --- | --- | --- |
| Navy | `#0B1437` | Headings, hero/footers |
| Primary (indigo) | `#4338CA` | Links, primary buttons, prices |
| Primary tint | `#EEF0FF` | Chips, soft backgrounds |
| Accent (saffron orange) | `#FF8A1F` | Main call-to-action buttons, highlights |
| Teal | `#0EA5A4` | Secondary accent, gradients |
| WhatsApp green | `#25D366` | WhatsApp buttons only |
| Ink / Muted | `#1C2540` / `#5B6585` | Body / secondary text |
| Line / Background | `#E4E8F5` / `#F7F8FD` | Borders / page background |

Contrast: text on backgrounds must meet WCAG AA (4.5:1). White text on the orange accent is used only on large/bold button text; verify in Phase 6.

### 3.2 Typography
- Font: **Geist** (already included by the Next.js scaffold via `next/font`, no new dependency). Fallback: system sans-serif.
- Scale: H1 `clamp(2.2rem, 5vw, 3.6rem)` weight 800; H2 `clamp(1.7rem, 3.4vw, 2.5rem)` weight 800; H3 1.15rem weight 700; body 1rem/1.6; small 0.85rem.
- Tight letter-spacing on headings (−0.02em).

### 3.3 Layout and shape
- Max content width 1160 px, 20 px side padding; sections 84 px vertical padding (smaller on mobile).
- Breakpoints: 600 / 860 / 960 px (Tailwind `sm`, `md`, `lg` equivalents).
- Radius: cards 18 px, buttons 14 px, hero card 26 px, pills fully rounded.
- Shadows: soft indigo-tinted (`0 10px 30px -12px`, large `0 24px 60px -20px`).

### 3.4 Motion (Framer Motion)
- Section content fade-up on scroll (opacity + 24 px translate, ~0.6–0.7 s, once).
- Card hover lift (−6 px) and shadow increase.
- Hero form card gentle floating loop.
- Buttons lift 2 px on hover.
- Stagger children in grids.
- Respect `prefers-reduced-motion`: disable all non-essential motion.

### 3.5 Icons and imagery
- Final build uses simple inline SVG icons created in-project (no icon library). The preview uses emoji as stand-ins.
- Illustrations/photos: placeholders now; optimized `next/image` with alt text when real images arrive.

## 4. Reusable components (to build in Phase 6)
| Component | Notes |
| --- | --- |
| `Container`, `Section`, `SectionHeading` | Layout primitives |
| `Button` (variants: accent, primary, outline, ghost, whatsapp) | Link or button |
| `Navbar` (+ mobile drawer), `TopBar`, `Footer` | Contact info from settings |
| `FloatingActions` | Call + WhatsApp, fixed bottom-right |
| `Hero`, `StatsBar`, `FeaturedServices` | Homepage |
| `ServiceCard`, `CategoryCard`, `BlogCard`, `TestimonialCard` | Cards |
| `StepsList`, `Checklist` (required documents), `Timeline` | Service content |
| `Accordion` (FAQ) | Native `details` or accessible custom |
| `InquiryForm` (service and general variants) | Validation, honeypot, consent, success/error states |
| `PriceTag` | Fixed / starting from / contact us |
| `Breadcrumbs`, `Badge`, `Chip` | Small elements |
| `Reveal` (Framer Motion wrapper) | Consistent scroll animation |
| `Skeleton`, `EmptyState`, `ErrorState` | Loading and error states |

## 5. Sitemap
```
Home
├── About
├── Services (all)
│   ├── GST & Business Registration (featured)
│   │   ├── GST Registration
│   │   ├── GST Return Filing
│   │   ├── GST Correction
│   │   ├── MSME Registration
│   │   ├── FSSAI Registration
│   │   ├── Shop Registration
│   │   └── Trade Licence
│   ├── Citizen Documentation
│   │   ├── Aadhaar
│   │   ├── PAN Card
│   │   ├── Voter ID
│   │   └── Ration Card
│   ├── Travel → Railway Tickets
│   └── Other Government Services
├── Blog → Post
├── FAQs
├── Contact
├── Privacy Policy
├── Terms and Conditions
├── Disclaimer
└── (Phase 9–10) Admin: Login, Dashboard, Categories, Services, FAQs, Blogs, Inquiries, Settings, SEO
```
Category list is dummy; the owner's final list will replace it.

## 6. Navigation
- **Top bar (desktop):** address, phone, email, hours.
- **Main nav:** Home · **GST & Business** (accent colour) · Services · About · Blog · FAQ · Contact · [Call Now button].
- **Mobile:** logo, call icon, hamburger drawer with the same links; floating Call/WhatsApp buttons.
- **Footer:** brand blurb, service links, company/legal links, contact details, disclaimer line.

## 7. Page wireframes (structure and order)

### 7.1 Homepage
1. Top bar + sticky navbar (blurred white).
2. **Hero** — gradient background; headline with highlighted keyword; short lead; two buttons (Explore GST Services, WhatsApp); three trust chips; floating "Get a free call back" mini form card (name, mobile, service, submit, "no Aadhaar/PAN" note).
3. **Stats bar** overlapping the hero bottom: customers, services, years, rating (dummy).
4. **GST and Business band** — 6 featured service cards with price.
5. **Citizen services grid** — 6 cards.
6. **How it works** — 4 numbered steps.
7. **Testimonials** — 3 cards (dummy).
8. **Blog preview** — 3 latest posts.
9. **FAQ accordion** — top 4.
10. **CTA banner** — Call and WhatsApp.
11. **Footer** with disclaimer.

### 7.2 Services listing
Page hero with title → search/filter field → category tabs/chips → grouped service cards (GST & Business shown first).

### 7.3 Category page
Hero with category title/description → service cards grid → "Need help choosing?" CTA.

### 7.4 Service detail page
- Gradient page hero: breadcrumbs, badge, title, short description, chips (turnaround, checklist, support).
- Two columns on desktop (single column on mobile):
  - **Left:** About this service · Required documents checklist · Process timeline · FAQs · Related services.
  - **Right (sticky):** price block (type, amount, note) · inquiry form · WhatsApp button (pre-filled message) · "no Aadhaar/PAN" note.
- Mobile: sticky bottom bar with Call, WhatsApp, "Inquire".

### 7.5 About
Hero · story · mission/values · numbers · team (dummy) · CTA.

### 7.6 Contact
Contact cards (phone, WhatsApp, email, address, hours) · general contact form · map link placeholder · FAQ shortcut.

### 7.7 Blog list and post
List: hero, grid of cards with pagination. Post: title, date, featured image, readable article column (max ~720 px), related services CTA, related posts.

### 7.8 FAQs
Hero · category chips · accordions · CTA "Didn't find your answer?".

### 7.9 Legal pages
Simple readable article layout with "last updated" date.

### 7.10 404 / error
Friendly illustration, links to Home and Services, call button.

## 8. UX rules
1. Primary action on every screen: **Call** (orange) with WhatsApp secondary.
2. Forms: labels above fields, inline errors, disabled submit while sending, clear success message; keyboard accessible.
3. Forms never ask for Aadhaar/PAN or files; helper text reminds users.
4. Prices always show their type ("starting from", "per return", "contact us") and a note about government fees.
5. One H1 per page; headings in order; descriptive link text.
6. Touch targets at least 44 px; body text at least 16 px on mobile.
7. Loading skeletons and friendly error/empty states for every data-driven section.
8. Disclaimer visible in footer and on service pages.

## 9. Admin panel design direction (Phases 9–10, brief)
- Clean light dashboard: left sidebar navigation, top bar with admin name/logout.
- Cards for summary counts, table-based lists with search, filter and pagination, form pages with inline validation and confirmation dialogs.
- Same colour tokens and components as the public site for consistency, but a denser layout.
- Detailed admin screens will be designed at the start of Phase 9.

## 10. Dummy-data strategy (for Phase 6)
- Public UI is built against typed dummy data in a single folder (e.g. `src/data/`), using the same shapes the Phase 4 API will return, so swapping to real API calls in Phase 8 needs minimal changes.
- Company name, contact info, prices, statistics and testimonials are placeholders and clearly replaceable.
- Dummy data must never include real personal information.

## 11. Accessibility and performance targets
- WCAG 2.1 AA goals: contrast, focus rings, labels, alt text, skip-to-content link, reduced-motion support.
- Performance: server components by default; client components only for forms, accordions and animation; `next/image`; font via `next/font`; Largest Contentful Paint under 2.5 s on mobile.

## 12. Open questions for the owner
1. Do you like the colour direction (indigo + orange + teal)? Any preferred brand colours or an existing logo?
2. Light or dark preference for the overall look (current design is light with a dark hero)?
3. Should the call-back form appear in the homepage hero as designed?
4. Any reference websites you like?
5. Are testimonials and statistics allowed on the site (needs real, verifiable data later)?
6. Hindi/regional language support — affects text lengths and font choice.

## 13. Approval
| Name | Role | Decision | Date |
| --- | --- | --- | --- |
| Owner | Business owner | Approved with dummy and default data | 2026-12-19 |
