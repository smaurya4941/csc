import type { MetadataRoute } from "next";
import { getSettings } from "@/lib/content";
import { siteOrigin } from "@/lib/metadata";
export default async function robots(): Promise<MetadataRoute.Robots> {
  const settings = (await getSettings());
  const blocked =
    settings.is_demo ||
    !settings.allow_indexing ||
    process.env.NODE_ENV !== "production";
  return {
    rules: { userAgent: "*", disallow: blocked ? "/" : "/admin" },
    ...(settings.sitemap_enabled
      ? { sitemap: new URL("/sitemap.xml", siteOrigin).toString() }
      : {}),
  };
}
