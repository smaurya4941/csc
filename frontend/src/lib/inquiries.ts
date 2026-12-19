import type { InquiryPayload, InquiryResult } from "@/types/api";

const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL;
const GENERIC = "Please check your details and try again.";

type ErrorBody = {
  message?: string;
  code?: string;
  errors?: Record<string, string[]>;
};

/**
 * Browser-side inquiry submission. Plain JSON, no cookies or CSRF token (the
 * public endpoint is stateless). Never throws: network failures and server
 * errors become `unavailable` so the form can keep the visitor's input.
 */
export async function submitInquiry(
  payload: InquiryPayload,
): Promise<InquiryResult> {
  if (!API_BASE_URL) return { kind: "unavailable" };
  let response: Response;
  try {
    response = await fetch(`${API_BASE_URL}/inquiries`, {
      method: "POST",
      headers: { Accept: "application/json", "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
  } catch {
    return { kind: "unavailable" };
  }

  let body: ErrorBody | null = null;
  try {
    body = (await response.json()) as ErrorBody;
  } catch {
    body = null;
  }

  if (response.ok) {
    // 201 first submission, 200 safe replay of the same submission.
    return { kind: "success", message: body?.message ?? "Thank you." };
  }
  if (response.status === 422) {
    return body?.errors
      ? { kind: "validation", errors: body.errors }
      : { kind: "rejected", message: body?.message ?? GENERIC };
  }
  if (response.status === 409) {
    return body?.code === "privacy_policy_changed"
      ? { kind: "policy_changed", message: body.message ?? GENERIC }
      : { kind: "conflict", message: body?.message ?? GENERIC };
  }
  if (response.status === 429) {
    const retry = Number(response.headers.get("Retry-After"));
    return {
      kind: "throttled",
      retryAfterSeconds: Number.isFinite(retry) && retry > 0 ? retry : null,
    };
  }
  return { kind: "unavailable" };
}

/** Current privacy policy version, used after a `policy_changed` response. */
export async function fetchPolicyVersion(): Promise<number | null> {
  if (!API_BASE_URL) return null;
  try {
    const response = await fetch(`${API_BASE_URL}/settings`, {
      headers: { Accept: "application/json" },
      cache: "no-store",
    });
    if (!response.ok) return null;
    const body = (await response.json()) as {
      data?: { privacy_policy_version?: number };
    };
    return body.data?.privacy_policy_version ?? null;
  } catch {
    return null;
  }
}
