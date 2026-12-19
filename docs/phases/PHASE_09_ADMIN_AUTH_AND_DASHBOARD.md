# Phase 9 — Admin Authentication and Dashboard Foundation

Status: **implemented; awaiting owner review.** Scope: secure admin login (Sanctum first-party SPA session), authorization, password change, dashboard API and a dashboard shell. Content management (categories, services, blogs, FAQs, settings, inquiry handling) is Phase 10.

## Creating the first admin
There is no registration and no seeded credential. From `backend/`:

```
php artisan admin:create someone@example.com --name="Full Name"   # password asked at a hidden prompt (min 12, mixed case, number)
php artisan admin:reset-password someone@example.com              # recovery path (reset-by-email is disabled)
php artisan admin:revoke someone@example.com                      # removes access; the user row is kept
```
Passwords are never accepted as arguments. `users.is_admin` (migration `2026_12_21_000014`, default `false`) is not mass-assignable. Ordinary users get no admin access.

## Backend
| Endpoint | Behaviour |
| --- | --- |
| `GET /sanctum/csrf-cookie` | Sets CSRF/session cookies (credentialed, from the frontend origin) |
| `POST /api/admin/login` | `email`, `password` → `200 {data:{id,name,email}}`; session id regenerated. Wrong password, unknown email and non-admin accounts all return the **same** `401 Invalid email or password.`; no session (non-browser caller) → `419` |
| `GET /api/admin/me` | Current admin |
| `POST /api/admin/logout` | `204`; session invalidated and CSRF token regenerated |
| `PATCH /api/admin/password` | Verifies current password; new password ≥ 12 chars, mixed case, a number, confirmed and different; hashes it; rotates the session id; **ends all other sessions** |
| `GET /api/admin/dashboard` | `new_inquiries`, `total_inquiries`, `active_services` (service **and** category active), `published_blogs`, latest 5 inquiries (`InquirySummary`, never the token) |

Security properties
- Every route except login requires `auth:sanctum` **and** the `admin` middleware (403 for authenticated non-admins). `is_admin` is re-checked on every request, so revocation is immediate.
- CSRF is enforced for first-party mutations (419 without the `X-XSRF-TOKEN` header); public routes remain stateless (Phase 8).
- Login throttle: 5/min per normalized email + IP and 20/min per IP; password change 5/min per user; generic 429 with `Retry-After`.
- All admin responses: `Cache-Control: no-store, private`, `X-Robots-Tag: noindex`. Session cookie is HttpOnly, SameSite=Lax (add `SESSION_SECURE_COOKIE=true` in production).
- No registration or password-reset routes exist (verified by tests). Resources expose only id/name/email, never hashes.

Code: `app/Http/Controllers/Api/Admin`, `app/Http/Middleware/{EnsureAdmin,PrivateAdminResponse}.php`, `app/Http/Requests/Admin`, `app/Http/Resources/Admin`, `app/Console/Commands/Admin*.php`, `app/Support/AdminPassword.php`, `routes/api/admin.php`.

## Frontend (`/admin`, never indexed, outside the public layout)
- `/admin/login`, `/admin` (dashboard), `/admin/account` (change password).
- `src/lib/admin/api.ts`: credentialed fetch, CSRF cookie bootstrap, decoded `X-XSRF-TOKEN` on mutations, one automatic retry on 419, distinct network-error vs API-error handling.
- `AdminSessionProvider` verifies `/api/admin/me` before rendering anything protected, redirects anonymous visitors to login, and re-checks when the tab regains focus so an expired session sends the user back to login with a notice. Any 401 from a call ends the local session.
- Shell: sidebar (Dashboard, Account, disabled "coming soon" modules for Phase 10), top bar with name and sign-out. Responsive; inline validation; data rendered as text only.
- Root layout prop type loosened to `{ children }` so a second route group can exist.

## Verification (actually run)
- Backend: 108 tests pass on MariaDB 10.4 (temporary `csc_test` DB, dropped); 99 pass + 9 constraint tests skipped on SQLite. 29 new admin tests cover: login/session/regeneration, uniform 401s, validation, throttles, logout, 401/403, immediate revocation, mass-assignment, absence of register/reset routes, private headers, cookie flags, enforced CSRF (419), password change (rotation, old password dead, other sessions ended, throttle, no password echo), dashboard counts/ordering/empty state, and the three artisan commands (hashing, weak/mismatched passwords, no password argument, seeder creates no users). Pint passes.
- Frontend: ESLint clean; `next build` succeeds with the new routes.
- Real browser (headless Chrome, production build, temporary admin and customer accounts, since deleted): anonymous `/admin` → login; wrong password and customer account → same error; admin login → dashboard with correct counts and latest inquiries; an inquiry name containing `<b>` rendered as literal text; reload and revisit keep the session; wrong current password and weak new password show field errors; password change succeeds; sign-out and re-visit redirect to login; old password rejected, new accepted; cleared cookies + tab refocus → login with "session has ended"; `robots` meta `noindex, nofollow`.

## Known issues / notes
- Cross-origin cookie scope: local dev works because `localhost` ports share cookies. Production needs HTTPS, the frontend and API on the same site (e.g. `app.` and `api.` subdomains) with `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `SANCTUM_STATEFUL_DOMAINS` and `FRONTEND_URL` set accordingly, and the XSRF cookie readable by the frontend (same parent domain). A single-origin proxy setup also works (`NEXT_PUBLIC_BACKEND_ORIGIN`).
- Admin pages are client-rendered behind a session check (no server-side cookie forwarding); every backend action independently authorizes. A flash of "Checking your session…" is expected.
- A request in flight during a password change can find its session ended (hash rotation); the user just signs in again.
- Sessions are file-based (idle expiry 120 min); no "remember me", MFA or email reset by design.
- Account lockout recovery is `admin:reset-password` on the server.
- Concurrent multi-process login/throttle behaviour was tested logically, not under load (Phase 11).
