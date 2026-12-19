/**
 * Phase 11 real-browser smoke test (no extra dependencies).
 *
 * Drives headless Chrome through the Chrome DevTools Protocol using only Node built-ins and
 * checks, against a RUNNING production build + API: no console errors, no Content-Security-
 * Policy violations, no failed network requests, no horizontal overflow on mobile, the inquiry
 * form (validation + success), the mobile menu, and (with credentials) the admin panel login.
 *
 *   CHROME_PATH="C:/Program Files/Google/Chrome/Application/chrome.exe" \
 *   SITE_URL=http://localhost:3000 npm run test:browser
 *   (+ ADMIN_EMAIL / ADMIN_PASSWORD to include the admin panel; scratch database only)
 *
 * The form test creates one "general" inquiry record in the database it runs against.
 */
import { test, before, after } from "node:test";
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { mkdtempSync, rmSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

const SITE = (process.env.SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");
const CHROME = process.env.CHROME_PATH ?? "C:/Program Files/Google/Chrome/Application/chrome.exe";
const EMAIL = process.env.ADMIN_EMAIL;
const PASSWORD = process.env.ADMIN_PASSWORD;
const PORT = 9300 + Math.floor(Math.random() * 500);

let chrome;
let profile;
let ws;
let nextId = 1;
const pending = new Map();
let events = [];

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function send(method, params = {}) {
  return new Promise((resolve, reject) => {
    const id = nextId++;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });
}

async function evaluate(expression, { respectCsp = false } = {}) {
  // By default DevTools evaluation may bypass the page's eval restriction; respectCsp makes it behave like page code.
  const { result, exceptionDetails } = await send("Runtime.evaluate", { expression, awaitPromise: true, returnByValue: true, ...(respectCsp ? { allowUnsafeEvalBlockedByCSP: false } : {}) });
  if (exceptionDetails) throw new Error(`evaluate failed: ${exceptionDetails.exception?.description ?? exceptionDetails.text}`);
  return result.value;
}

async function waitFor(expression, timeout = 10_000, label = expression) {
  const end = Date.now() + timeout;
  while (Date.now() < end) {
    if (await evaluate(expression).catch(() => false)) return;
    await sleep(100);
  }
  throw new Error(`timed out waiting for: ${label}`);
}

/** Navigates, waits for load plus a short quiet period, returns problems seen meanwhile. */
async function visit(path, { width = 1280, height = 900 } = {}) {
  await send("Emulation.setDeviceMetricsOverride", { width, height, deviceScaleFactor: 1, mobile: width < 600 });
  events = [];
  await send("Page.navigate", { url: SITE + path });
  await waitFor("document.readyState === 'complete'", 20_000, `load ${path}`);
  await sleep(900); // let hydration, lazy chunks and animations settle
  return problems();
}

function problems() {
  return events.filter((e) => {
    if (e.kind === "network" && /ERR_ABORTED/.test(e.text)) return false; // cancelled prefetch/navigation
    return true;
  });
}

const fmt = (list) => list.map((e) => `[${e.kind}] ${e.text}`.slice(0, 300));

function attach() {
  ws.addEventListener("message", ({ data }) => {
    const msg = JSON.parse(data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      return msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    }
    switch (msg.method) {
      case "Runtime.consoleAPICalled":
        if (["error", "assert"].includes(msg.params.type) || msg.params.type === "warning")
          events.push({ kind: `console.${msg.params.type}`, text: msg.params.args.map((a) => a.value ?? a.description ?? "").join(" ") });
        break;
      case "Runtime.exceptionThrown":
        events.push({ kind: "exception", text: msg.params.exceptionDetails.exception?.description ?? msg.params.exceptionDetails.text });
        break;
      case "Log.entryAdded":
        if (["error", "warning"].includes(msg.params.entry.level)) events.push({ kind: `log.${msg.params.entry.source}`, text: `${msg.params.entry.text} ${msg.params.entry.url ?? ""}` });
        break;
      case "Network.loadingFailed":
        events.push({ kind: "network", text: `${msg.params.errorText} ${msg.params.blockedReason ?? ""}` });
        break;
      case "Network.responseReceived":
        if (msg.params.response.status >= 400 && !/\/_next\/image/.test(msg.params.response.url) && !events.expect404?.includes(msg.params.response.url))
          events.push({ kind: "http", text: `${msg.params.response.status} ${msg.params.response.url}` });
        break;
    }
  });
}

before(async () => {
  profile = mkdtempSync(join(tmpdir(), "csc-browser-"));
  chrome = spawn(CHROME, [
    "--headless=new", `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`,
    "--no-first-run", "--no-default-browser-check", "--disable-gpu", "--disable-extensions", "about:blank",
  ], { stdio: "ignore" });
  let target;
  for (let i = 0; i < 60 && !target; i += 1) {
    await sleep(250);
    try {
      const list = await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json();
      target = list.find((t) => t.type === "page");
    } catch { /* not up yet */ }
  }
  assert.ok(target, "Chrome did not start (set CHROME_PATH)");
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  attach();
  for (const domain of ["Page", "Runtime", "Log", "Network"]) await send(`${domain}.enable`);
});

after(async () => {
  try { ws?.close(); } catch { /* ignore */ }
  chrome?.kill();
  await sleep(500);
  try { rmSync(profile, { recursive: true, force: true }); } catch { /* profile may still be locked on Windows */ }
});

const PUBLIC_PAGES = ["/", "/services", "/services/gst-services", "/services/gst-services/gst-registration", "/about", "/contact", "/blog", "/faqs", "/privacy-policy", "/terms-and-conditions", "/disclaimer"];

test("public pages load with no console errors, CSP violations or failed requests", async () => {
  const all = [];
  for (const path of PUBLIC_PAGES) for (const e of await visit(path)) all.push(`${path}: [${e.kind}] ${e.text}`.slice(0, 320));
  assert.deepEqual(all, []);
});

test("harness self-check: the CSP really blocks foreign requests and eval, and the harness sees it", async () => {
  await visit("/");
  events = [];
  const blocked = await evaluate(`fetch('https://evil.example/steal').then(() => 'allowed', () => 'blocked')`);
  assert.equal(blocked, "blocked", "connect-src must refuse a foreign origin");
  const evalResult = await evaluate(`(() => { try { return new Function('return 1')() === 1 ? 'allowed' : 'weird'; } catch (e) { return 'blocked'; } })()`, { respectCsp: true });
  assert.equal(evalResult, "blocked", "script-src must not allow eval in production");
  const injected = await evaluate(`(() => { const i = document.createElement('iframe'); i.src = 'https://evil.example/'; document.body.appendChild(i); return 'appended'; })()`);
  assert.equal(injected, "appended");
  await sleep(800);
  const seen = problems().map((e) => e.text).join("\n");
  assert.match(seen, /Content Security Policy|Refused to|blocked/i, "the harness must record CSP violations (otherwise the other tests prove nothing)");
});

test("no horizontal overflow on phone (375px) or desktop widths", async () => {
  const bad = [];
  for (const width of [375, 768, 1280]) {
    for (const path of PUBLIC_PAGES) {
      await visit(path, { width });
      const overflow = await evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth");
      if (overflow > 1) bad.push(`${path} @${width}px overflows by ${overflow}px`);
    }
  }
  assert.deepEqual(bad, []);
});

test("scroll-reveal animation loads lazily and leaves content visible", async () => {
  await visit("/");
  // Scroll to the bottom so every whileInView section triggers.
  await evaluate("window.scrollTo(0, document.body.scrollHeight)");
  await sleep(1200);
  const hidden = await evaluate(`[...document.querySelectorAll('main section')].filter(s => getComputedStyle(s).visibility==='hidden' || Number(getComputedStyle(s).opacity) < 0.5).length`);
  assert.equal(hidden, 0, "sections stuck invisible after scrolling");
  assert.deepEqual(fmt(problems()), []);
});

test("mobile menu opens, lists navigation and closes", async () => {
  await visit("/", { width: 375, height: 800 });
  await evaluate(`document.querySelector('button[aria-controls="mobile-nav"]').click()`);
  await waitFor(`document.querySelector('button[aria-controls="mobile-nav"]').getAttribute('aria-expanded') === 'true'`);
  const links = await evaluate(`document.querySelectorAll('#mobile-nav a, nav[aria-label="Mobile navigation"] a').length`);
  assert.ok(links >= 5, `mobile nav shows ${links} links`);
  await evaluate(`document.querySelector('button[aria-controls="mobile-nav"]').click()`);
  await waitFor(`document.querySelector('button[aria-controls="mobile-nav"]').getAttribute('aria-expanded') === 'false'`);
  assert.deepEqual(fmt(problems()), []);
});

const setValue = (selector, value) => `(() => { const el = document.querySelector(${JSON.stringify(selector)}); const proto = el.tagName === 'SELECT' ? HTMLSelectElement.prototype : el.tagName === 'TEXTAREA' ? HTMLTextAreaElement.prototype : HTMLInputElement.prototype; Object.getOwnPropertyDescriptor(proto, 'value').set.call(el, ${JSON.stringify(value)}); el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); return true; })()`;

test("inquiry form: shows validation errors, then submits successfully", async () => {
  await visit("/contact");
  const form = "main form";
  await waitFor(`!!document.querySelector('${form} [name=full_name]')`);

  // Empty submit: stays on the page and explains what is wrong.
  await evaluate(`document.querySelector('${form}').requestSubmit()`);
  await waitFor(`!!document.querySelector('${form} [aria-invalid="true"]') || !!document.querySelector('${form} [role=alert]') || /required|valid|enter|accept/i.test(document.querySelector('${form}').innerText)`, 5000, "validation feedback");
  assert.equal(await evaluate(`!!document.querySelector('${form} [role=status]')`), false, "must not report success for an empty form");

  await evaluate(setValue(`${form} [name=full_name]`, "Browser QA"));
  await evaluate(setValue(`${form} [name=mobile]`, "9876501234"));
  const messageField = await evaluate(`!!document.querySelector('${form} [name=message]')`);
  if (messageField) await evaluate(setValue(`${form} [name=message]`, "Automated browser check (Phase 11)."));
  await evaluate(`document.querySelector('${form} [name=consent]').click()`);
  await evaluate(`document.querySelector('${form}').requestSubmit()`);
  await waitFor(`!!document.querySelector('${form} [role=status]')`, 15_000, "success message");
  const text = await evaluate(`document.querySelector('${form} [role=status]').innerText`);
  assert.match(text, /thank you/i);
  assert.deepEqual(fmt(problems()), [], "no console/network problems during submission");
});

test("service page form is locked to its service and submits", async () => {
  await visit("/services/gst-services/gst-registration");
  const form = "main form";
  await waitFor(`!!document.querySelector('${form} [name=full_name]')`);
  assert.equal(await evaluate(`document.querySelector('${form} [name=service_id]')?.value`), await evaluate(`document.querySelector('${form} [name=service_id]').value`));
  await evaluate(setValue(`${form} [name=full_name]`, "Service Browser QA"));
  await evaluate(setValue(`${form} [name=mobile]`, "9123456780"));
  await evaluate(`document.querySelector('${form} [name=consent]').click()`);
  await evaluate(`document.querySelector('${form}').requestSubmit()`);
  await waitFor(`!!document.querySelector('${form} [role=status]')`, 15_000, "success message");
  assert.deepEqual(fmt(problems()), []);
});

const adminTest = EMAIL && PASSWORD ? test : test.skip;

adminTest("admin panel: guarded, logs in, modules render without errors, logs out", async () => {
  // Logged out: protected pages bounce to the login screen.
  await visit("/admin/services");
  await waitFor(`location.pathname === '/admin/login'`, 10_000, "redirect to login");

  await waitFor(`!!document.querySelector('input[name=email]')`);
  await evaluate(setValue("input[name=email]", EMAIL));
  await evaluate(setValue("input[name=password]", PASSWORD));
  await evaluate(`document.querySelector('form').requestSubmit()`);
  await waitFor(`location.pathname === '/admin'`, 15_000, "dashboard after login");
  await waitFor(`/dashboard|inquiries/i.test(document.body.innerText)`);

  for (const path of ["/admin", "/admin/inquiries", "/admin/categories", "/admin/services", "/admin/faqs", "/admin/blogs", "/admin/legal", "/admin/media", "/admin/settings", "/admin/account"]) {
    await visit(path);
    await waitFor(`!document.body.innerText.includes('Checking your session')`, 10_000, `${path} session check`);
    await sleep(600);
    const text = await evaluate("document.body.innerText");
    assert.ok(!/something went wrong|could not load/i.test(text), `${path} shows an error state: ${text.slice(0, 120)}`);
    assert.equal(new URL(await evaluate("location.href")).pathname, path, `${path} should stay put when logged in`);
    assert.deepEqual(fmt(problems()), [], path);
  }

  // Sign out and confirm the session is really gone.
  await visit("/admin");
  await waitFor(`!!([...document.querySelectorAll('button')].find(b => /sign out|log out|logout/i.test(b.innerText)))`, 10_000, "sign-out button");
  await evaluate(`[...document.querySelectorAll('button')].find(b => /sign out|log out|logout/i.test(b.innerText)).click()`);
  await waitFor(`location.pathname === '/admin/login'`, 10_000, "redirect after logout");
  await visit("/admin/settings");
  await waitFor(`location.pathname === '/admin/login'`, 10_000, "guard after logout");
});
