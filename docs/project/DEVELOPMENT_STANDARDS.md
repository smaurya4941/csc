# Development Standards

## Coding standards
- Clean, readable, type-safe code. TypeScript strict mode; avoid `any`.
- Separation of concerns: UI components, API client (`src/lib`), types (`src/types`) on the frontend; controllers thin, validation in Form Requests, logic in services on the backend.
- No unnecessary abstractions, premature optimization or extra dependencies.
- Laravel: PSR-12, use native validation, middleware, policies and Eloquent.
- Frontend: server components by default; client components only when needed. Use Tailwind utilities and Framer Motion for animation; no other UI libraries. Use native Fetch.

## Security principles
- Never commit secrets; only `.env.example` is tracked.
- Validate all input server-side; escape output; use Eloquent bindings.
- Do not collect Aadhaar/PAN numbers or identity documents.
- CORS limited to known origins; Sanctum for admin only; rate-limit public forms.
- `APP_DEBUG=false` in production; never expose server/config details in responses.
- Log without personal or sensitive data.

## Naming conventions
- React components/files: `PascalCase.tsx`; hooks `useThing`; utilities `camelCase.ts`.
- TypeScript types/interfaces: `PascalCase`.
- Laravel: classes `PascalCase`, methods/variables `camelCase`, tables `snake_case` plural, columns `snake_case`, routes kebab-case.
- Git branches: `feature/…`, `fix/…`, `docs/…`.

## Error handling principles
- API returns JSON with appropriate HTTP status codes (validation 422, auth 401/403, not found 404).
- Frontend handles network and non-2xx errors explicitly and shows user-friendly messages.
- Do not leak stack traces or internals to users in production.

## API conventions
- REST, JSON, prefix `/api`, plural nouns, standard HTTP verbs.
- Consistent response shape; validation errors in Laravel's standard format.
- Public endpoints are read-only except inquiry submission; admin endpoints are protected by Sanctum.
- Document each endpoint in `docs/api/`.

## SEO considerations
- Unique title/description per page via Next.js metadata; canonical URLs.
- Semantic HTML, one `h1` per page, descriptive URLs/slugs.
- Server-render content pages; sitemap.xml, robots.txt, structured data (Phase 6+).
- Fast loading: optimized images, minimal client JS.

## Git practices
- One repository at the root; no nested repos.
- Small, focused commits with clear messages; commit only when requested.
- Track lock files (`package-lock.json`, `composer.lock`).
- Never commit `node_modules`, `vendor`, `.next`, logs or env files.
- No pushes to a remote until the owner provides the repository URL and asks.
