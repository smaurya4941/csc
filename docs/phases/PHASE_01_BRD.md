# Phase 1 — Business Requirements Document (BRD)

| Field | Value |
| --- | --- |
| Project | Prachaar (codename CSC) — Common Service Centre and Business Documentation Website |
| Phase | 1 — Project Discovery and Business Requirements |
| Version | 1.0 (approved working requirements) |
| Date | 2026-12-19 |
| Status | **Approved by owner on 2026-12-19 with dummy and default data** |

The owner approved development using dummy business data and the documented defaults. Items marked **[TBC]** remain placeholders for real business information or launch decisions. Phase 4 records the proposed technical defaults and resolves implementation-level choices.

---

## 1. Purpose of this document
This BRD defines *what the business needs* from the CSC website and why. It is the basis for the Functional Requirements Document (Phase 2). It does not describe technical design.

## 2. Business background
The company provides citizen documentation services and business registration services to individuals and small businesses. Today, customers must contact the company directly (in person, phone or WhatsApp). The company wants a professional website that presents its services clearly, builds trust, and converts visitors into inquiries.

Company brand name: **Prachaar**. Legal entity name, location(s), years of operation and final branding assets: **[TBC]**.

## 3. Business objectives
| ID | Objective | Success indicator (targets [TBC]) |
| --- | --- | --- |
| BO-1 | Generate more customer inquiries | Number of inquiry forms, calls and WhatsApp clicks per month |
| BO-2 | Give GST and business registration services prominent visibility (top business priority) | GST/business services reachable within one click from the homepage; share of inquiries for these services |
| BO-3 | Explain each service clearly: what it is, price, required documents | Fewer repeat "what documents do I need?" calls |
| BO-4 | Build trust and credibility | Professional design, clear contact details, FAQs, legal pages |
| BO-5 | Gain organic search visibility for local and service searches | Search impressions/rankings for target service keywords |
| BO-6 | Let staff manage content and inquiries without a developer (Priority 2) | Staff can update services, prices, blogs and FAQs themselves |

## 4. Scope

### 4.1 In scope — Version 1.0
**Priority 1 — Public website:** homepage; about us; service categories; service detail pages with pricing and required documents; service-specific inquiry forms; general contact form; contact information; direct call and WhatsApp links; blogs; FAQs; privacy policy, terms and conditions, disclaimer; SEO-friendly dynamic pages.

**Priority 2 — Admin panel:** secure admin login; dashboard; management of service categories, services, pricing, required documents, customer inquiries, blogs, FAQs, website settings, contact information and SEO settings.

### 4.2 Out of scope — Version 1.0
Customer login, registration or dashboard; online application processing; application tracking; document uploading; payment gateway; government API integrations; WhatsApp API (a plain link is allowed); wallet or franchise management. Public forms must not collect Aadhaar numbers, PAN numbers or identity documents.

Service requests are processed **manually** by the company after an inquiry.

## 5. Stakeholders
| Stakeholder | Interest | Role in project |
| --- | --- | --- |
| Business owner / client | Business growth, brand, approvals | Approves each phase and content |
| Company staff / admin users | Handle inquiries, update content | Use admin panel; names and count **[TBC]** |
| Customers (citizens) | Find services, prices, documents; get help | Browse site, submit inquiries |
| Business customers (GST, MSME, FSSAI, etc.) | Registration and compliance help | Browse site, submit inquiries |
| Developer / AI coding agents | Build and maintain | Follow roadmap and standards |

## 6. Target audience
- **Citizens** needing Aadhaar, PAN, Voter ID, ration card help or railway tickets. Likely mobile-first, varied digital literacy, may prefer simple language and phone/WhatsApp contact. Languages: English only or also Hindi/regional **[TBC]**.
- **Small business owners and professionals** needing GST registration, returns and corrections, shop registration, trade licence, MSME and FSSAI. Higher-value, recurring (e.g. monthly GST returns) customers.
- Geographic service area: local only or wider (online/remote service) **[TBC]**.

## 7. Services in scope
| Category | Services |
| --- | --- |
| Citizen documentation | Aadhaar enrolment and correction assistance; PAN card creation and correction; Voter ID assistance; Ration card assistance |
| Travel | Railway ticket booking |
| **Business (high priority)** | **GST registration; GST return filing; GST correction**; Shop registration; Trade licence; MSME registration; FSSAI registration |
| Other | Other government documentation services (list **[TBC]**) |

For every service the business must supply: description, process summary, price (or "starting from" / on request **[TBC]**), required documents, expected turnaround **[TBC]**, and FAQs.

## 8. Business requirements
| ID | Requirement | Priority |
| --- | --- | --- |
| BR-1 | Visitors can browse services grouped by category | Must |
| BR-2 | GST and business registration services are given prominent placement | Must |
| BR-3 | Each service has its own page with description, price and required documents | Must |
| BR-4 | Visitors can submit a service-specific inquiry and a general contact message | Must |
| BR-5 | Visitors can call or open WhatsApp with one tap from any page | Must |
| BR-6 | Inquiries are stored and visible to staff so none are missed | Must |
| BR-7 | The site works well on mobile phones and is fast on average connections | Must |
| BR-8 | Pages are search-engine friendly (titles, descriptions, clean URLs, structure) | Must |
| BR-9 | Blog and FAQ content can be published to attract and inform visitors | Should |
| BR-10 | Privacy policy, terms and a disclaimer (the company is not a government body, if applicable) are published | Must |
| BR-11 | Only authorised staff can access the admin panel | Must |
| BR-12 | Staff can edit services, prices, required documents, blogs, FAQs, contact details and SEO data without a developer | Must (Priority 2) |
| BR-13 | Inquiry forms do not collect Aadhaar/PAN numbers or identity documents | Must |
| BR-14 | Staff are notified of new inquiries (method **[TBC]**: admin dashboard only, or also email) | Should |

## 9. Constraints
- **Technology (fixed):** Next.js + TypeScript, Tailwind CSS, Framer Motion, Laravel, MySQL, Sanctum (admin only), REST API, Git/GitHub. No additional frameworks or packages without approval.
- **Sequence:** public website first, admin panel second, per the 12-phase roadmap.
- **Environment:** development on Windows 11, Intel i3, 8 GB RAM; lightweight tooling.
- **Compliance:** handle personal data (name, phone, optional email, message) minimally and lawfully; Indian data-protection obligations to be reviewed **[TBC]**.
- **Budget, timeline and hosting:** **[TBC]**.

## 10. Assumptions
1. Customers contact the company; the company completes government-portal work manually and offline from the website.
2. Prices shown are indicative and government fees may be extra **[TBC]**.
3. Content (text, prices, logo, photos) is provided or approved by the owner.
4. One admin role is enough for V1.0 (multiple roles **[TBC]**).
5. A domain name and hosting will be arranged by the owner before launch.

## 11. Risks
| Risk | Impact | Mitigation |
| --- | --- | --- |
| Visitors mistake the company for an official government site | Legal and trust risk | Clear disclaimer on every relevant page and footer |
| Personal data misuse or leak | Legal and reputational | Collect minimum data; secure admin; no identity numbers/uploads |
| Spam submissions on forms | Wasted staff time | Server-side validation and rate limiting (Phase 8/11) |
| Outdated prices or document lists | Customer dissatisfaction | Admin-editable content; periodic review owner |
| Delayed content from client | Schedule slip | Use dummy data in Phase 6; collect content in parallel |
| Government rules change | Incorrect information | Review process and "last updated" dates |

## 12. Success criteria for Version 1.0
- All Priority 1 pages are live, responsive and reviewed by the client (Milestone 1).
- Inquiries from every form reach the admin panel (Milestone 2).
- Staff can maintain content without developer help.
- Security, testing and SEO checks pass (Phase 11).

## 13. Open questions for the business owner
1. Company legal/brand name, tagline, logo and brand colours?
2. Location(s), service area, and working hours?
3. Phone number(s), WhatsApp number, email, address?
4. Final list of services, categories and the "other documentation services"?
5. Pricing approach for each service: fixed, "starting from", or on request? Are government fees shown separately?
6. Languages required: English only, or also Hindi/regional?
7. Who writes and maintains blog, FAQ and legal content?
8. How should staff be notified of new inquiries (admin panel only, email, other)?
9. How many admin users and any role differences?
10. Domain name and hosting already chosen?
11. Competitor or reference websites you like?
12. Any target launch date and budget constraints?
13. Any official registrations or licences to display (e.g. CSC/VLE ID)?

## 14. Approval
| Name | Role | Decision | Date |
| --- | --- | --- | --- |
| Owner | Business owner | Approved with dummy and default data | 2026-12-19 |
