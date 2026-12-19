import { notFound, permanentRedirect } from "next/navigation";
import { resolveRedirect } from "@/lib/content";

/**
 * For a missing content page: if the path was renamed, permanently redirect to
 * its current location (the API only resolves visible targets); otherwise 404.
 */
export async function notFoundOrRedirect(path: string): Promise<never> {
  const current = await resolveRedirect(path);
  if (current && current !== path) permanentRedirect(current);
  notFound();
}
