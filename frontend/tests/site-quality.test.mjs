/**
 * Phase 11 site quality suite (no extra dependencies: Node's built-in test runner + fetch).
 *
 * Crawls a RUNNING production build (`npm run build && npm start`) together with its
 * API and checks SEO, accessibility basics, security headers, caching and performance
 * budgets on every discoverable public page.
 *
 *   SITE_URL=http://localhost:3000 API_URL=http://localhost:8000/api npm run test:quality
 *   EXPECT_INDEXABLE=true   -> assert the launch state (robots allow, no noindex)
 *   EXPECT_INDEXABLE=false  -> assert the demo state (default: everything noindex)
 */
import { test, before } from "node:test";
import assert from "node:assert/strict";
import { gzipSync } from "node:zlib";

const SITE = (process.env.SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");
const API = (process.env.API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
const INDEXABLE = process.env.EXPECT_INDEXABLE === "true";
// Compressed (over-the-wire) JavaScript per page; Next.js + React alone are ~110 KB.
const JS_BUDGET_BYTES = Number(process.env.JS_BUDGET_BYTES ?? 200_000);
const HTML_BUDGET_BYTES = Number(process.env.HTML_BUDGET_BYTES ?? 250_000);
const FIXED = ["/", "/services", "/about", "/contact", "/blog", "/faqs", "/privacy-policy", "/terms-and-conditions", "/disclaimer"];

/** @type {Map<string, {status:number, html:string, headers:Headers, ms:number}>} */
const pages = new Map();

const get = async (path, init) => {
  const started = performance.now();
  const res = await fetch(SITE + path, { redirect: "manual", ...init });
  const html = await res.text();
  return { status: res.status, html, headers: res.headers, ms: performance.now() - started };
};

const internalLinks = (html) => {
  const out = new Set();
  for (const m of html.matchAll(/<a\s[^>]*href="([^"#?]*)(?:[?#][^"]*)?"/gi)) {
    const href = m[1];
    if (href.startsWith("/") && !href.startsWith("//") && !href.startsWith("/admin") && !href.startsWith("/_next")) out.add(href);
  }
  return out;
};

const tag = (html, re) => re.exec(html)?.[1];
const decode = (s) => s?.replace(/&amp;/g, "&").replace(/&#x27;/g, "'").replace(/&quot;/g, '"').replace(/&lt;/g, "<").replace(/&gt;/g, ">");

before(async () => {
  const sitemap = await get("/sitemap.xml");
  const fromSitemap = [...sitemap.html.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => new URL(decode(m[1])).pathname);
  const queue = [...new Set([...FIXED, ...fromSitemap])];
  const seen = new Set();
  while (queue.length) {
    const path = queue.shift();
    if (seen.has(path)) continue;
    seen.add(path);
    const page = await get(path);
    pages.set(path, page);
    if (page.status === 200) for (const link of internalLinks(page.html)) if (!seen.has(link)) queue.push(link);
  }
});

test("crawl found the whole public site and every page returns 200", () => {
  assert.ok(pages.size >= 25, `expected the full catalogue, crawled only ${pages.size} pages`);
  const bad = [...pages].filter(([, p]) => p.status !== 200).map(([path, p]) => `${path} → ${p.status}`);
  assert.deepEqual(bad, [], "broken internal links / pages");
});

test("every page has a unique title, a description, a canonical URL and one h1", () => {
  const titles = new Map();
  const problems = [];
  for (const [path, { html }] of pages) {
    const title = decode(tag(html, /<title>([^<]*)<\/title>/));
    const description = tag(html, /<meta name="description" content="([^"]*)"/);
    const canonical = tag(html, /<link rel="canonical" href="([^"]*)"/);
    const h1s = (html.match(/<h1[\s>]/g) ?? []).length;

    if (!title) problems.push(`${path}: no <title>`);
    else if (title.length > 70) problems.push(`${path}: title ${title.length} chars (>70)`);
    if (titles.has(title)) problems.push(`${path}: duplicate title with ${titles.get(title)} ("${title}")`);
    titles.set(title, path);
    if (!description || description.length < 30) problems.push(`${path}: missing/short meta description`);
    else if (description.length > 200) problems.push(`${path}: description ${description.length} chars (>200)`);
    const expected = SITE + (path === "/" ? "" : path);
    if (!canonical || canonical.replace(/\/$/, "") !== expected) problems.push(`${path}: canonical ${canonical} ≠ ${expected}`);
    if (h1s !== 1) problems.push(`${path}: ${h1s} <h1> elements`);
  }
  assert.deepEqual(problems, []);
});

test("document basics: lang, viewport, Open Graph, no leaked placeholders", () => {
  const problems = [];
  for (const [path, { html }] of pages) {
    if (!/<html[^>]*\slang="en"/.test(html)) problems.push(`${path}: <html lang>`);
    if (!/<meta name="viewport"/.test(html)) problems.push(`${path}: viewport meta`);
    if (!/<meta property="og:title"/.test(html)) problems.push(`${path}: og:title`);
    const text = html.replace(/<script[\s\S]*?<\/script>/g, "").replace(/<style[\s\S]*?<\/style>/g, "").replace(/<[^>]+>/g, " ");
    for (const bad of ["undefined", "[object Object]", "NaN", "null%"]) if (text.includes(bad)) problems.push(`${path}: visible "${bad}"`);
  }
  assert.deepEqual(problems, []);
});

test("accessibility basics: image alts, link/button names, safe external links, heading order", () => {
  const problems = [];
  for (const [path, { html }] of pages) {
    for (const m of html.matchAll(/<img\b[^>]*>/g)) if (!/\balt="/.test(m[0])) problems.push(`${path}: <img> without alt`);
    for (const m of html.matchAll(/<a\b([^>]*)>([\s\S]*?)<\/a>/g)) {
      const name = m[2].replace(/<[^>]+>/g, "").trim();
      // Partially prerendered pages stream some content in later; React leaves empty
      // <template id="P:n"> placeholders in the initial HTML, which browsers fill in.
      if (/^(\s*<template id="P:\d+"><\/template>)+\s*$/.test(m[2])) continue;
      if (!name && !/aria-label="[^"]+"/.test(m[1]) && !/<img[^>]*alt="[^"]+"/.test(m[2]) && !/<svg[^>]*aria-label/.test(m[2])) problems.push(`${path}: link without accessible name: ${m[0].slice(0, 400)}`);
      if (/target="_blank"/.test(m[1]) && !/rel="[^"]*noopener/.test(m[1])) problems.push(`${path}: target=_blank without noopener`);
    }
    for (const m of html.matchAll(/<button\b([^>]*)>([\s\S]*?)<\/button>/g)) {
      const name = m[2].replace(/<[^>]+>/g, "").trim();
      if (!name && !/aria-label="[^"]+"/.test(m[1])) problems.push(`${path}: button without accessible name`);
    }
    // Form controls must be labelled (label[for], wrapping label, or aria-label).
    for (const m of html.matchAll(/<(input|select|textarea)\b([^>]*)>/g)) {
      if (/type="(hidden|submit|button|checkbox)"/.test(m[2]) && !/type="checkbox"/.test(m[2])) continue;
      if (/aria-hidden="true"/.test(m[2]) || /tabindex="-1"/.test(m[2])) continue; // honeypot
      const id = /\bid="([^"]+)"/.exec(m[2])?.[1];
      const wrapped = [...html.matchAll(/<label\b[^>]*>([\s\S]*?)<\/label>/g)].some((l) => l[1].includes(m[0]));
      const labelled = /aria-label(ledby)?="/.test(m[2]) || wrapped || (id && new RegExp(`<label[^>]*for="${id}"`).test(html));
      if (!labelled) problems.push(`${path}: unlabelled <${m[1]}> (${m[2].slice(0, 50)})`);
    }
    const levels = [...html.matchAll(/<h([1-6])[\s>]/g)].map((m) => Number(m[1]));
    for (let i = 1; i < levels.length; i += 1) if (levels[i] - levels[i - 1] > 1) { problems.push(`${path}: heading jumps h${levels[i - 1]} → h${levels[i]}`); break; }
  }
  assert.deepEqual(problems, []);
});

test("structured data is valid JSON and uses absolute site URLs", () => {
  const problems = [];
  let blocks = 0;
  for (const [path, { html }] of pages) {
    for (const m of html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)) {
      blocks += 1;
      try {
        const data = JSON.parse(m[1]);
        if (!data["@context"] || !data["@type"]) problems.push(`${path}: JSON-LD missing @context/@type`);
        if (JSON.stringify(data).includes("localhost:8")) problems.push(`${path}: JSON-LD leaks API origin`);
      } catch {
        problems.push(`${path}: invalid JSON-LD`);
      }
    }
  }
  assert.ok(blocks > 0, "no structured data found anywhere");
  assert.deepEqual(problems, []);
});

test("indexing directives match the configured state", async () => {
  const robotsTxt = (await get("/robots.txt")).html;
  const problems = [];
  if (INDEXABLE) {
    assert.match(robotsTxt, /Disallow: \/admin/, "launch state must still block /admin");
    assert.doesNotMatch(robotsTxt, /^Disallow: \/\s*$/m, "launch state must not block the whole site");
    assert.match(robotsTxt, /Sitemap: /);
    for (const [path, { html }] of pages) if (/<meta name="robots" content="[^"]*noindex/.test(html)) problems.push(`${path}: noindex in launch state`);
  } else {
    assert.match(robotsTxt, /^Disallow: \/\s*$/m, "demo state must block the whole site");
    for (const [path, { html }] of pages) if (!/<meta name="robots" content="[^"]*noindex/.test(html)) problems.push(`${path}: indexable in demo state`);
  }
  assert.deepEqual(problems, []);
});

test("sitemap lists absolute, unique, resolvable URLs on this origin", async () => {
  const xml = (await get("/sitemap.xml")).html;
  const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => decode(m[1]));
  assert.ok(locs.length >= 25);
  assert.equal(new Set(locs).size, locs.length, "duplicate sitemap URLs");
  for (const loc of locs) {
    assert.equal(new URL(loc).origin, SITE, `foreign origin in sitemap: ${loc}`);
    assert.ok(pages.has(new URL(loc).pathname), `sitemap URL not crawlable: ${loc}`);
  }
  assert.ok(!locs.some((l) => l.includes("/admin")), "admin must not be in the sitemap");
});

test("security headers are present on pages, 404s, robots and the admin panel", async () => {
  const targets = ["/", "/about", "/services/gst-services", "/robots.txt", "/does-not-exist", "/admin/login"];
  for (const path of targets) {
    const { headers } = await get(path);
    const csp = headers.get("content-security-policy") ?? "";
    assert.match(csp, /frame-ancestors 'none'/, `${path}: CSP frame-ancestors`);
    assert.match(csp, /object-src 'none'/, `${path}: CSP object-src`);
    assert.match(csp, /base-uri 'self'/, `${path}: CSP base-uri`);
    assert.doesNotMatch(csp, /\*(?!\.)/, `${path}: CSP must not contain wildcards`);
    assert.equal(headers.get("x-content-type-options"), "nosniff", path);
    assert.equal(headers.get("x-frame-options"), "DENY", path);
    assert.ok(headers.get("referrer-policy"), `${path}: referrer-policy`);
    assert.ok(headers.get("permissions-policy"), `${path}: permissions-policy`);
    assert.equal(headers.get("x-powered-by"), null, `${path}: x-powered-by must be hidden`);
  }
});

test("admin panel is private: no-store and noindex, unknown routes are real 404s", async () => {
  for (const path of ["/admin", "/admin/login", "/admin/services"]) {
    const { headers, html } = await get(path);
    assert.match(headers.get("cache-control") ?? "", /no-store/, `${path} cache-control`);
    assert.match(headers.get("x-robots-tag") ?? "", /noindex/, `${path} x-robots-tag`);
    assert.match(html, /<meta name="robots" content="[^"]*noindex/, `${path} robots meta`);
  }
  for (const path of ["/nope", "/services/nope", "/services/gst-services/nope", "/blog/nope", "/privacy-policy/extra", "/admin/nope"]) {
    assert.equal((await get(path)).status, 404, `${path} must be a real 404`);
  }
});

test("performance budgets: HTML size, JavaScript weight, warm response time", async () => {
  const report = [];
  const scripts = new Map();
  for (const [path, page] of pages) {
    assert.ok(Buffer.byteLength(page.html) <= HTML_BUDGET_BYTES, `${path} HTML is ${Buffer.byteLength(page.html)} bytes (budget ${HTML_BUDGET_BYTES})`);
    const srcs = [...page.html.matchAll(/<script[^>]*\ssrc="([^"]+\.js[^"]*)"/g)].map((m) => m[1]);
    let total = 0;
    for (const src of new Set(srcs)) {
      if (!scripts.has(src)) scripts.set(src, gzipSync(Buffer.from(await (await fetch(SITE + src)).text())).length);
      total += scripts.get(src);
    }
    report.push({ path, kb: Math.round(total / 1024) });
    assert.ok(total <= JS_BUDGET_BYTES, `${path} loads ${total} gzipped bytes of JavaScript (budget ${JS_BUDGET_BYTES})`);
  }
  console.log("  JS per page (KB, gzipped):", report.sort((a, b) => b.kb - a.kb).slice(0, 4).map((r) => `${r.path}=${r.kb}`).join("  "));

  // Prerendered pages must be fast once warm (second request).
  const slow = [];
  for (const path of ["/", "/services", "/about", "/services/gst-services/gst-registration"]) {
    await get(path);
    const { ms } = await get(path);
    if (ms > 400) slow.push(`${path} ${Math.round(ms)}ms`);
  }
  assert.deepEqual(slow, []);
});

test("static assets are immutable-cached and compressed responses are offered", async () => {
  const html = pages.get("/").html;
  const asset = /\/_next\/static\/[^"]+\.(?:js|css)/.exec(html)?.[0];
  assert.ok(asset, "no static asset found on the homepage");
  const res = await fetch(SITE + asset, { headers: { "Accept-Encoding": "gzip" } });
  assert.match(res.headers.get("cache-control") ?? "", /immutable/, "hashed assets must be immutable");
  assert.equal(res.headers.get("content-encoding"), "gzip", "assets should be compressed");
});

test("API: CORS limited to the site origin, JSON errors, private admin responses", async () => {
  const ok = await fetch(`${API}/settings`, { headers: { Origin: SITE } });
  assert.equal(ok.status, 200);
  assert.equal(ok.headers.get("access-control-allow-origin"), SITE);
  assert.equal(ok.headers.get("x-content-type-options"), "nosniff");

  const evil = await fetch(`${API}/settings`, { headers: { Origin: "https://evil.example" } });
  assert.notEqual(evil.headers.get("access-control-allow-origin"), "https://evil.example");

  const missing = await fetch(`${API}/nope`, { headers: { Accept: "application/json" } });
  assert.equal(missing.status, 404);
  assert.deepEqual(await missing.json(), { message: "Resource not found." });

  const admin = await fetch(`${API}/admin/me`, { headers: { Accept: "application/json", Origin: SITE } });
  assert.equal(admin.status, 401);
  assert.match(admin.headers.get("cache-control") ?? "", /no-store/);
  assert.equal(admin.headers.get("x-powered-by"), null);
});

test("inquiry form end-to-end: validation, success, idempotent replay, no PII echo", async () => {
  const policy = await (await fetch(`${API}/legal-pages/privacy-policy`)).json();
  const version = policy.data.version;
  const body = {
    submission_token: crypto.randomUUID(),
    type: "general",
    full_name: "Quality Check",
    mobile: "9876543210",
    message: "Automated Phase 11 check.",
    source_path: "/contact",
    consent: true,
    privacy_policy_version: version,
  };
  const post = (payload) =>
    fetch(`${API}/inquiries`, { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json", Origin: SITE }, body: JSON.stringify(payload) });

  const bad = await post({ ...body, submission_token: crypto.randomUUID(), mobile: "123" });
  assert.equal(bad.status, 422);

  const first = await post(body);
  assert.equal(first.status, 201);
  const text = await first.text();
  assert.ok(!text.includes("9876543210") && !text.includes("Quality Check"), "response must not echo personal data");

  const replay = await post(body);
  assert.ok([200, 201].includes(replay.status), `replay returned ${replay.status}`);
  const changed = await post({ ...body, message: "Different content, same token." });
  assert.equal(changed.status, 409, "same token with different content must conflict");
});
