# Project Context

> **Company name: Prachaar** (project codename: CSC). **All business data is currently dummy** (phone, email, address, prices, statistics, testimonials, service details). The owner will replace it later. Build everything so dummy data is isolated and easy to swap.

## Overview
CSC is a professional, service-oriented, lead-generation website for a company providing citizen documentation and business registration services. It must be modern, SEO-friendly, responsive, secure and scalable.

Services: Aadhaar enrolment/correction assistance, PAN creation/correction, Voter ID, Ration card, railway ticket booking, GST registration / return filing / correction, shop registration, trade licence, MSME, FSSAI, and other government documentation services.

## Business objectives
- Generate customer inquiries (call, WhatsApp link, forms).
- Give GST and business registration services prominent placement (major business priority).
- Present clear service information: pricing, required documents, FAQs.
- Build trust and organic search visibility (blogs, SEO-friendly dynamic pages).

## Finalized technology stack
- Frontend: Next.js (App Router), TypeScript, Tailwind CSS, Framer Motion, native Fetch API
- Backend: Laravel (PHP), REST API, modular monolith, Laravel Sanctum (admin only)
- Database: MySQL (centralized)
- VCS: Git / GitHub, single monorepo

## Version 1.0 scope
**Priority 1 — Public website:** homepage, about, service categories, service detail pages, pricing, required documents, service-specific inquiry forms, general contact form, contact info, call and WhatsApp links, blogs, FAQs, privacy policy, terms, disclaimer, SEO-friendly dynamic pages.

**Priority 2 — Admin panel:** secure admin login, dashboard, category / service / pricing / required-document management, inquiry management, blog and FAQ management, website settings, contact information, SEO settings.

Customers browse and contact the company; the company processes requests manually.

## Explicitly excluded features
Customer login/registration/dashboard, online application processing, application tracking, document uploading, payment gateway, government API integrations, WhatsApp API (direct link only), wallet/franchise management. Public forms must not collect Aadhaar numbers, PAN numbers or identity documents.

Excluded technologies: WordPress, Filament, Bootstrap, Material UI, Shadcn UI, other UI libraries, Redux, Axios, React Hook Form, Zod, Spatie packages, Redis, Docker, Kubernetes, MongoDB, PostgreSQL, Firebase, Supabase, GraphQL, microservices.

## Development priorities
1. Public website before admin panel.
2. Follow the 12-phase roadmap; no premature implementation.
3. Keep the stack and tooling lightweight (Windows 11, i3, 8 GB RAM).

## Latest finalized requirements
The requirements above are the latest finalized set and override earlier conversation versions. The business database schema is finalized in Phase 4 before any implementation.

## Business content and launch details to supply

On 2026-12-19 the owner approved Phases 1–3 and authorized Phase 4, using dummy business data and documented defaults. Development can proceed on those defaults; the following real business and launch details remain to be supplied.

- Legal entity name, final logo and branding assets. Prachaar is the approved brand name and the Phase 3 visual direction is approved.
- Contact details (phone, WhatsApp number, address, hours) and service area.
- Final service list, categories and pricing (fixed vs. "starting from" vs. on request).
- Required-document lists per service and who maintains them.
- Content ownership (blogs, FAQs, legal pages) and languages (English only or also Hindi/regional).
- Inquiry handling: notification method (email/phone), response-time policy.
- Domain name and hosting provider for production.
- Legal wording for privacy policy, terms and disclaimer (including non-affiliation with government bodies).
