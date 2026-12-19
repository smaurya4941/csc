import type { HealthResponse } from "@/types/api";

const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL;

/** Non-2xx API response. `body` is the parsed JSON error payload when present. */
export class ApiError extends Error {
  readonly status: number;
  readonly body: unknown;
  constructor(status: number, body: unknown) {
    super(`API request failed with status ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.body = body;
  }
}

function endpoint(path: string) {
  if (!API_BASE_URL) {
    throw new Error("NEXT_PUBLIC_API_BASE_URL is not configured");
  }
  return `${API_BASE_URL}${path}`;
}

async function parseBody(response: Response): Promise<unknown> {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

/**
 * Thin wrapper around the browser-native Fetch API for the Laravel REST API.
 * Throws a network Error for connection failures and ApiError for non-2xx.
 */
export async function apiFetch<T>(
  path: string,
  init?: RequestInit,
): Promise<T> {
  const response = await fetch(endpoint(path), {
    ...init,
    headers: { Accept: "application/json", ...init?.headers },
  });
  if (!response.ok) throw new ApiError(response.status, await parseBody(response));
  return (await response.json()) as T;
}

/** GET returning `null` for 404 (missing or publicly invisible resources). */
export async function apiGet<T>(
  path: string,
  init?: RequestInit,
): Promise<T | null> {
  try {
    return await apiFetch<T>(path, init);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

type Page<T> = {
  data: T[];
  meta: { current_page: number; last_page: number };
};

/**
 * Reads every page of a collection endpoint (50 items per request). A 404
 * (e.g. a filter naming an invisible category) means "no results".
 */
export async function apiGetAll<T>(path: string): Promise<T[]> {
  const separator = path.includes("?") ? "&" : "?";
  const items: T[] = [];
  for (let page = 1; ; page += 1) {
    const result = await apiGet<Page<T>>(
      `${path}${separator}per_page=50&page=${page}`,
    );
    if (!result) return [];
    items.push(...result.data);
    if (page >= result.meta.last_page) return items;
  }
}

export function getHealth(): Promise<HealthResponse> {
  return apiFetch<HealthResponse>("/health");
}
