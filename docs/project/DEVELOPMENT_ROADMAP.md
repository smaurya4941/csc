# Development Roadmap

Follow strictly. Each phase requires owner approval before the next begins.

## Stage A — Planning and Foundation

| Phase | Title | Description | Deliverables | Depends on |
| --- | --- | --- | --- | --- |
| 1 | Project Discovery and Business Requirements (BRD) | Goals, audience, services, scope | BRD document | — |
| 2 | Functional Requirements and Workflows (FRD) | Features, user flows, inquiry workflow | FRD document | 1 |
| 3 | UI/UX Design and Website Structure | Sitemap, wireframes, visual direction | Sitemap, wireframes, design guidelines | 2 |
| 4 | System Architecture, Database and API Design | Final architecture, schema, REST API spec | Architecture, ERD/schema, API docs | 2, 3 |
| 5 | Project Initialization and Environment Setup | Frontend/backend/DB foundation, Git, docs | Running skeleton, health check | 4 (foundation set up early at owner's request) |

## Stage B — Public Website Development

| Phase | Title | Description | Deliverables | Depends on |
| --- | --- | --- | --- | --- |
| 6 | Public Website UI Development (dummy data) | All public pages built with static data | Responsive public UI | 3, 5 |
| 7 | Backend Core Modules and Public APIs | Models, migrations, public read APIs | Public REST APIs | 4, 5 |
| 8 | Inquiry System and Complete Frontend Integration | Inquiry APIs/forms, replace dummy data | Working public site | 6, 7 |

**MILESTONE 1:** Fully functional public website ready for client review.

## Stage C — Admin Panel Development

| Phase | Title | Description | Deliverables | Depends on |
| --- | --- | --- | --- | --- |
| 9 | Admin Authentication and Dashboard Foundation | Sanctum SPA login, dashboard shell | Secure admin login, dashboard | Milestone 1 |
| 10 | Admin Management Modules | CRUD for categories, services, pricing, documents, inquiries, blogs, FAQs, settings, SEO | Admin modules | 9 |

**MILESTONE 2:** Fully functional custom admin panel.

## Stage D — Quality Assurance and Launch

| Phase | Title | Description | Deliverables | Depends on |
| --- | --- | --- | --- | --- |
| 11 | Testing, Security and Optimization | Testing, security review, performance and SEO checks | Test report, fixes | Milestone 2 |
| 12 | Production Deployment and Launch | Hosting, production config, go-live | Live website | 11 |

Public website development has higher priority than the admin panel.
