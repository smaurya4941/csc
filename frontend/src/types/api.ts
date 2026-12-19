/** Response shape of GET /api/health. */
export interface HealthResponse {
  status: string;
  message: string;
}

/** Body of POST /api/inquiries (Phase 8 contract). */
export interface InquiryPayload {
  submission_token: string;
  type: "service" | "callback" | "general";
  full_name: string;
  mobile: string;
  email: string | null;
  service_id: number | null;
  city: string | null;
  message: string | null;
  source_path: string;
  consent: true;
  privacy_policy_version: number;
}

/** Every outcome the form must handle, so the UI never inspects raw responses. */
export type InquiryResult =
  | { kind: "success"; message: string }
  | { kind: "validation"; errors: Record<string, string[]> }
  | { kind: "policy_changed"; message: string }
  | { kind: "conflict"; message: string }
  | { kind: "throttled"; retryAfterSeconds: number | null }
  | { kind: "rejected"; message: string }
  | { kind: "unavailable" };
