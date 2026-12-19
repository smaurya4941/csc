"use client";

/**
 * Browser-side client for the admin API (Laravel Sanctum first-party SPA flow):
 * credentialed requests, CSRF cookie bootstrap, decoded XSRF header on
 * mutations, one automatic retry on 419. Responses are never cached.
 */

const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL ?? "";
// Sanctum's CSRF endpoint lives outside /api, on the backend origin.
const BACKEND_ORIGIN =
  process.env.NEXT_PUBLIC_BACKEND_ORIGIN ?? API_BASE_URL.replace(/\/api\/?$/, "");

export class AdminApiError extends Error {
  readonly status: number;
  readonly body: { message?: string; errors?: Record<string, string[]> } | null;
  constructor(status: number, body: AdminApiError["body"]) {
    super(body?.message ?? `Request failed with status ${status}`);
    this.name = "AdminApiError";
    this.status = status;
    this.body = body;
  }
  /** First validation message per field. */
  fieldErrors(): Record<string, string> {
    return Object.fromEntries(
      Object.entries(this.body?.errors ?? {}).map(([field, messages]) => [
        field,
        messages[0],
      ]),
    );
  }
}

/** The browser could not reach the API at all. */
export class AdminNetworkError extends Error {
  constructor() {
    super("Could not reach the server.");
    this.name = "AdminNetworkError";
  }
}

function xsrfToken(): string | null {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : null;
}

async function fetchCsrfCookie(): Promise<void> {
  try {
    await fetch(`${BACKEND_ORIGIN}/sanctum/csrf-cookie`, {
      credentials: "include",
      headers: { Accept: "application/json" },
      cache: "no-store",
    });
  } catch {
    throw new AdminNetworkError();
  }
}

async function send(
  method: string,
  path: string,
  body: unknown,
): Promise<Response> {
  const mutating = method !== "GET";
  const headers: Record<string, string> = { Accept: "application/json" };
  const isForm = body instanceof FormData;
  if (mutating) {
    // Multipart bodies get their boundary-bearing Content-Type from the browser.
    if (!isForm) headers["Content-Type"] = "application/json";
    const token = xsrfToken();
    if (token) headers["X-XSRF-TOKEN"] = token;
  }
  try {
    return await fetch(`${API_BASE_URL}${path}`, {
      method,
      headers,
      credentials: "include",
      cache: "no-store",
      body:
        body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    });
  } catch {
    throw new AdminNetworkError();
  }
}

export async function adminRequest<T>(
  method: "GET" | "POST" | "PATCH" | "DELETE",
  path: string,
  body?: unknown,
): Promise<T> {
  if (method !== "GET" && !xsrfToken()) await fetchCsrfCookie();

  let response = await send(method, path, body);
  if (response.status === 419 && method !== "GET") {
    // CSRF/session token expired: re-establish the cookie and retry once.
    await fetchCsrfCookie();
    response = await send(method, path, body);
  }

  if (response.status === 204) return null as T;
  let parsed: unknown = null;
  try {
    parsed = await response.json();
  } catch {
    parsed = null;
  }
  if (!response.ok) {
    throw new AdminApiError(response.status, parsed as AdminApiError["body"]);
  }
  return parsed as T;
}
