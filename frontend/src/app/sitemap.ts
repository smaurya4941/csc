import type { MetadataRoute } from "next";
import { getSettings, getSitemapEntries } from "@/lib/content";
import { siteOrigin } from "@/lib/metadata";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  if (!(await getSettings()).sitemap_enabled) return [];
  // Canonical public paths and accurate last-modified dates come from the API.
  return (await getSitemapEntries()).map((entry) => ({
    url: new URL(entry.path, siteOrigin).toString(),
    ...(entry.last_modified
      ? { lastModified: new Date(entry.last_modified) }
      : {}),
  }));
}
