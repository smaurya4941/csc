import { cacheLife, cacheTag } from "next/cache";
import { apiGet, apiGetAll } from "@/lib/api";
import type {
  BlogDetail,
  BlogSummary,
  Category,
  Faq,
  LegalPage,
  PublicSettings,
  ServiceDetail,
  ServiceSummary,
} from "@/types/content";

/**
 * Public content provider backed by the Laravel API (Phase 8).
 * Reads are cached by Next.js (Cache Components) for a short period; a failed
 * API call throws and is never cached, while a missing resource yields
 * `undefined`/`[]` so pages can show their 404 state.
 */

type SitemapEntry = { path: string; last_modified: string | null };
type ServiceFilter = { category?: string; featured?: boolean; q?: string };

function serviceQuery({ category, featured, q }: ServiceFilter) {
  const query = new URLSearchParams();
  if (q) query.set("q", q);
  if (category) query.set("category", category);
  if (featured !== undefined) query.set("featured", String(featured));
  return query.size ? `?${query}` : "";
}

export async function getSettings(): Promise<PublicSettings> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: PublicSettings }>("/settings");
  if (!result) throw new Error("Site settings are not initialised");
  return result.data;
}

export async function getCategories(): Promise<Category[]> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  return apiGetAll<Category>("/categories");
}

export async function getCategory(slug: string): Promise<Category | undefined> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: Category }>(
    `/categories/${encodeURIComponent(slug)}`,
  );
  return result?.data;
}

async function listServices(
  category?: string,
  featured?: boolean,
): Promise<ServiceSummary[]> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  return apiGetAll<ServiceSummary>(`/services${serviceQuery({ category, featured })}`);
}

/**
 * Free-text search is user-controlled, so it bypasses the cache (an unbounded
 * set of query strings must not fill it); everything else is cached.
 */
export async function getServices(
  filter: ServiceFilter = {},
): Promise<ServiceSummary[]> {
  const q = filter.q?.trim().slice(0, 100);
  if (!q) return listServices(filter.category, filter.featured);
  return apiGetAll<ServiceSummary>(`/services${serviceQuery({ ...filter, q })}`);
}

export async function getService(
  category: string,
  slug: string,
): Promise<ServiceDetail | undefined> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: ServiceDetail }>(
    `/categories/${encodeURIComponent(category)}/services/${encodeURIComponent(slug)}`,
  );
  return result?.data;
}

/** `group` is "general" or a category slug (includes that category's service FAQs). */
export async function getFaqs(group?: string): Promise<Faq[]> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const query = !group
    ? ""
    : group === "general"
      ? "?group=general"
      : `?category=${encodeURIComponent(group)}`;
  return apiGetAll<Faq>(`/faqs${query}`);
}

export async function getBlogs(): Promise<BlogSummary[]> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  return apiGetAll<BlogSummary>("/blogs");
}

export async function getBlog(slug: string): Promise<BlogDetail | undefined> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: BlogDetail }>(
    `/blogs/${encodeURIComponent(slug)}`,
  );
  return result?.data;
}

export async function getLegalPage(
  slug: string,
): Promise<LegalPage | undefined> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: LegalPage }>(
    `/legal-pages/${encodeURIComponent(slug)}`,
  );
  return result?.data;
}

/** Canonical public paths with last-modified dates (empty when disabled). */
export async function getSitemapEntries(): Promise<SitemapEntry[]> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  return apiGetAll<SitemapEntry>("/sitemap");
}

/** Current canonical path for a historical URL, or null when there is none. */
export async function resolveRedirect(path: string): Promise<string | null> {
  "use cache";
  cacheLife("minutes");
  cacheTag("content");
  const result = await apiGet<{ data: { path: string } }>(
    `/redirects?path=${encodeURIComponent(path)}`,
  );
  return result?.data.path ?? null;
}
