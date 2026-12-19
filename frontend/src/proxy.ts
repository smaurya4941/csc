import { NextResponse, type NextRequest } from "next/server";

/**
 * Real HTTP status codes for catalogue URLs.
 *
 * With Cache Components, a page for a never-seen slug streams its shell first
 * (HTTP 200) and only then discovers that the content does not exist, so crawlers
 * would see "soft 404s" and renamed slugs would redirect client-side instead of
 * with a permanent redirect. This Proxy decides before rendering starts:
 *
 *  - path is a canonical public path (per the API sitemap)  -> render normally
 *  - path is a historical path that was renamed             -> 308 to the new path
 *  - anything else                                          -> real 404 page
 *
 * It FAILS OPEN: if the API is unreachable, slow, or its sitemap is disabled or
 * empty, the request is passed through to the normal page, which still shows the
 * correct UI (the page itself also resolves redirects and calls notFound()).
 */

const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL;
const REQUEST_TIMEOUT_MS = 2_000;
/** A cached path list is trusted this long (admin edits, e.g. renamed slugs, apply within it)... */
const PATHS_TTL_MS = 15_000;
/** ...but an unknown path re-reads the list when it is older than this, so content
 * created in the admin panel is reachable within seconds while random-slug floods
 * cost at most one sitemap read per interval. */
const PATHS_MIN_REFRESH_MS = 5_000;
const MAX_PATH_LENGTH = 360;
const REDIRECT_CACHE_MAX = 500;
const REDIRECT_TTL_MS = 30_000;

type PathList = { paths: Set<string>; loadedAt: number };

let pathList: PathList | null = null;
let loading: Promise<PathList | null> | null = null;
const redirectCache = new Map<string, { target: string | null; at: number }>();

async function apiJson(path: string): Promise<{ status: number; body: unknown } | null> {
  if (!API_BASE_URL) return null;
  try {
    const response = await fetch(`${API_BASE_URL}${path}`, {
      headers: { Accept: "application/json" },
      cache: "no-store",
      signal: AbortSignal.timeout(REQUEST_TIMEOUT_MS),
    });
    let body: unknown = null;
    try {
      body = await response.json();
    } catch {
      body = null;
    }
    return { status: response.status, body };
  } catch {
    return null;
  }
}

async function readAllPaths(): Promise<PathList | null> {
  const paths = new Set<string>();
  for (let page = 1; page <= 50; page += 1) {
    const result = await apiJson(`/sitemap?per_page=100&page=${page}`);
    if (!result || result.status !== 200) return null;
    const body = result.body as {
      data?: { path: string }[];
      meta?: { last_page?: number };
    };
    for (const entry of body.data ?? []) paths.add(entry.path);
    if (page >= (body.meta?.last_page ?? 1)) return { paths, loadedAt: Date.now() };
  }
  return null;
}

/** Single-flight loader so a burst of requests triggers one API read. */
function loadPaths(): Promise<PathList | null> {
  loading ??= readAllPaths()
    .then((list) => {
      if (list) pathList = list;
      return list ?? pathList;
    })
    .finally(() => {
      loading = null;
    });
  return loading;
}

async function currentPaths(forceIfOlderThan: number): Promise<PathList | null> {
  if (pathList && Date.now() - pathList.loadedAt < forceIfOlderThan) return pathList;
  return loadPaths();
}

/** Current canonical path for a renamed URL; `undefined` when the lookup failed. */
async function redirectTarget(path: string): Promise<string | null | undefined> {
  const cached = redirectCache.get(path);
  if (cached && Date.now() - cached.at < REDIRECT_TTL_MS) return cached.target;

  const result = await apiJson(`/redirects?path=${encodeURIComponent(path)}`);
  if (!result || (result.status !== 200 && result.status !== 404)) return undefined;

  const target =
    result.status === 200
      ? ((result.body as { data?: { path?: string } }).data?.path ?? null)
      : null;
  if (redirectCache.size >= REDIRECT_CACHE_MAX) {
    redirectCache.delete(redirectCache.keys().next().value as string);
  }
  redirectCache.set(path, { target, at: Date.now() });
  return target;
}

export async function proxy(request: NextRequest) {
  const raw = request.nextUrl.pathname;
  const path = raw.length > 1 ? raw.replace(/\/+$/, "") : raw;
  if (path.length > MAX_PATH_LENGTH) return notFound(request);

  const list = await currentPaths(PATHS_TTL_MS);
  // Fail open: no usable list (API down, sitemap disabled/empty) -> normal rendering.
  if (!list || list.paths.size === 0) return NextResponse.next();
  if (list.paths.has(path)) return NextResponse.next();

  // Unknown path: the list may simply be stale (content created moments ago).
  const fresh = await currentPaths(PATHS_MIN_REFRESH_MS);
  if (!fresh || fresh.paths.size === 0 || fresh.paths.has(path)) return NextResponse.next();

  const target = await redirectTarget(path);
  if (target === undefined) return NextResponse.next(); // lookup failed: fail open
  if (target && target !== path && fresh.paths.has(target)) {
    return NextResponse.redirect(new URL(target, request.url), 308);
  }
  return notFound(request);
}

/** Rewrite to a path no route owns so the root not-found page renders with HTTP 404. */
function notFound(request: NextRequest) {
  return NextResponse.rewrite(new URL("/_not-found-page", request.url));
}

export const config = {
  matcher: ["/services/:category", "/services/:category/:service", "/blog/:slug"],
};
