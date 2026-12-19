/**
 * Phase 11 admin end-to-end flow against a RUNNING stack (API + production frontend).
 *
 *   ADMIN_EMAIL=... ADMIN_PASSWORD=... SITE_URL=http://localhost:3000 \
 *   API_URL=http://localhost:8000/api npm run test:admin-flow
 *
 * Skipped unless ADMIN_EMAIL and ADMIN_PASSWORD are set (credentials are never stored in the
 * repository). It CREATES, RENAMES AND DELETES test records and leaves redirect rows behind:
 * run it only against a scratch or staging database, never production.
 */
import { test } from "node:test";
import assert from "node:assert/strict";

const SITE = (process.env.SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");
const API = (process.env.API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
const BACKEND = API.replace(/\/api$/, "");
const EMAIL = process.env.ADMIN_EMAIL;
const PASSWORD = process.env.ADMIN_PASSWORD;
const skip = !EMAIL || !PASSWORD ? "set ADMIN_EMAIL and ADMIN_PASSWORD to run" : false;

const jar = new Map();
const keep = (res) => {
  for (const line of res.headers.getSetCookie()) {
    const [pair] = line.split(";");
    const i = pair.indexOf("=");
    const name = pair.slice(0, i).trim();
    const value = pair.slice(i + 1);
    if (/expires=Thu, 01 Jan 1970/i.test(line) || value === "deleted") jar.delete(name);
    else jar.set(name, value);
  }
};
const cookieHeader = () => [...jar].map(([k, v]) => `${k}=${v}`).join("; ");

async function call(method, path, body, base = API) {
  const headers = { Accept: "application/json", Origin: SITE, Referer: `${SITE}/admin`, Cookie: cookieHeader() };
  if (method !== "GET") {
    headers["Content-Type"] = "application/json";
    if (jar.has("XSRF-TOKEN")) headers["X-XSRF-TOKEN"] = decodeURIComponent(jar.get("XSRF-TOKEN"));
  }
  const res = await fetch(base + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  keep(res);
  const text = await res.text();
  return { status: res.status, headers: res.headers, json: text ? JSON.parse(text) : null };
}

const stamp = Date.now().toString(36);
const ids = {};

test("admin can log in with CSRF protection; bad credentials and missing token are refused", { skip }, async () => {
  const anon = await call("GET", "/admin/me");
  assert.equal(anon.status, 401);

  await call("GET", "/sanctum/csrf-cookie", undefined, BACKEND);
  assert.ok(jar.has("XSRF-TOKEN"), "csrf cookie issued");

  const bad = await call("POST", "/admin/login", { email: EMAIL, password: "definitely-wrong-password" });
  assert.equal(bad.status, 401);
  assert.deepEqual(bad.json, { message: "Invalid email or password." });

  const ok = await call("POST", "/admin/login", { email: EMAIL, password: PASSWORD });
  assert.equal(ok.status, 200);
  assert.match(ok.headers.get("cache-control") ?? "", /no-store/);
  assert.equal(JSON.stringify(ok.json).includes("password"), false, "no secrets in the login response");

  const me = await call("GET", "/admin/me");
  assert.equal(me.status, 200);
  assert.equal(me.json.data.email, EMAIL);
});

test("content created in the admin panel appears on the public API and site", { skip }, async () => {
  const category = await call("POST", "/admin/categories", {
    name: `QA Category ${stamp}`, slug: `qa-category-${stamp}`, description: "Created by the Phase 11 admin flow test.", is_active: true,
  });
  assert.equal(category.status, 201, JSON.stringify(category.json));
  ids.category = category.json.data.id;

  const service = await call("POST", "/admin/services", {
    category_id: ids.category, name: `QA Service ${stamp}`, slug: `qa-service-${stamp}`,
    short_description: "Short text for QA.", description: "Long text for QA.", price_type: "contact_us",
    is_active: true,
    steps: [{ title: "Step one", description: "Do the first thing." }],
    required_documents: [{ name: "Any ID proof", note: "Do not send Aadhaar or PAN numbers." }],
  });
  assert.equal(service.status, 201, JSON.stringify(service.json));
  ids.service = service.json.data.id;

  const pub = await fetch(`${API}/categories/qa-category-${stamp}/services/qa-service-${stamp}`);
  assert.equal(pub.status, 200);
  const page = await fetch(`${SITE}/services/qa-category-${stamp}/qa-service-${stamp}`);
  assert.equal(page.status, 200, "new service page renders without a rebuild");
  assert.match(await page.text(), new RegExp(`QA Service ${stamp}`));
});

test("validation errors are clean 422s: duplicates, bad slugs, HTML, unknown keys", { skip }, async () => {
  const dup = await call("POST", "/admin/categories", { name: "Dup", slug: `qa-category-${stamp}`, description: "x" });
  assert.equal(dup.status, 422);
  assert.ok(dup.json.errors.slug);
  const badSlug = await call("POST", "/admin/categories", { name: "Bad", slug: "Not A Slug!", description: "x" });
  assert.equal(badSlug.status, 422, "slugs must be lowercase url-safe");
  const html = await call("POST", "/admin/faqs", { question: "<script>alert(1)</script>", answer: "a", is_active: true });
  assert.equal(html.status, 422, "HTML must be rejected in text fields");
  const unknown = await call("POST", "/admin/categories", { name: "X", slug: "x-y", description: "x", is_admin: true });
  assert.equal(unknown.status, 422, "unknown keys must be rejected");
});

test("renaming a slug creates a permanent redirect from the old URL", { skip }, async () => {
  const renamed = await call("PATCH", `/admin/services/${ids.service}`, { slug: `qa-service-renamed-${stamp}` });
  assert.equal(renamed.status, 200, JSON.stringify(renamed.json));

  const oldUrl = `${SITE}/services/qa-category-${stamp}/qa-service-${stamp}`;
  const newUrl = `/services/qa-category-${stamp}/qa-service-renamed-${stamp}`;
  // The proxy re-reads the sitemap within seconds when it meets an unknown path.
  let res;
  for (let i = 0; i < 30; i += 1) {
    res = await fetch(oldUrl, { redirect: "manual" });
    if (res.status === 308) break;
    await new Promise((r) => setTimeout(r, 1500));
  }
  assert.equal(res.status, 308, "old URL must permanently redirect");
  assert.equal(new URL(res.headers.get("location"), SITE).pathname, newUrl);
  assert.equal((await fetch(SITE + newUrl)).status, 200);
});

test("deactivating content hides it publicly; dependency rules block unsafe deletes", { skip }, async () => {
  const off = await call("PATCH", `/admin/services/${ids.service}`, { is_active: false });
  assert.equal(off.status, 200);
  const pub = await fetch(`${API}/categories/qa-category-${stamp}/services/qa-service-renamed-${stamp}`);
  assert.equal(pub.status, 404, "inactive service must be invisible");

  const blocked = await call("DELETE", `/admin/categories/${ids.category}`);
  assert.equal(blocked.status, 409, "category with services cannot be deleted");
  assert.equal(blocked.json.error ?? blocked.json.code ?? "has_dependencies", "has_dependencies");
});

test("cleanup: delete test records, then logout invalidates the session", { skip }, async () => {
  assert.equal((await call("DELETE", `/admin/services/${ids.service}`)).status, 204);
  assert.equal((await call("DELETE", `/admin/categories/${ids.category}`)).status, 204);

  const noToken = await fetch(`${API}/admin/logout`, { method: "POST", headers: { Accept: "application/json", Origin: SITE, Cookie: cookieHeader() } });
  assert.equal(noToken.status, 419, "logout without a CSRF token must be refused");
  if (process.env.EXPECT_DEBUG_OFF === "true") {
    const body = await noToken.text();
    for (const leak of ['"trace"', '"exception"', '"file"', "vendor\\"]) assert.ok(!body.includes(leak), `error body leaks ${leak}`);
  }

  assert.equal((await call("POST", "/admin/logout")).status, 204);
  assert.equal((await call("GET", "/admin/me")).status, 401, "session is gone after logout");
});
