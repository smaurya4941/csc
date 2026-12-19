import type { Metadata } from "next";
import { getSettings } from "@/lib/content";
import type { FixedPage, Seo } from "@/types/content";

export const siteOrigin = new URL(
  process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000",
);

export async function pageMetadata(
  title: string,
  description: string,
  path: string,
  seo?: Seo,
): Promise<Metadata> {
  const settings = (await getSettings());
  const resolvedTitle = settings.default_title_template.replace(
    "{title}",
    seo?.title || title,
  );
  const resolvedDescription =
    seo?.description || description || settings.default_meta_description;
  return {
    title: resolvedTitle,
    description: resolvedDescription,
    alternates: { canonical: path },
    openGraph: {
      title: resolvedTitle,
      description: resolvedDescription,
      url: path,
      siteName: settings.site_name,
      type: "website",
    },
    robots: {
      index:
        process.env.NODE_ENV === "production" &&
        !settings.is_demo &&
        settings.allow_indexing,
      follow: !settings.is_demo,
    },
  };
}

export async function fixedMetadata(
  page: FixedPage,
  title: string,
  description: string,
  path: string,
) {
  return pageMetadata(title, description, path, (await getSettings()).page_seo[page]);
}
