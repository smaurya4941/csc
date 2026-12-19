"use client";

import Link from "next/link";
import {
  useId,
  useRef,
  useState,
  useSyncExternalStore,
  type FormEvent,
} from "react";
import type { InquiryType, ServiceSummary } from "@/types/content";
import { Icon } from "@/components/ui/Icon";
import { fetchPolicyVersion, submitInquiry } from "@/lib/inquiries";
import type { InquiryPayload } from "@/types/api";

type Field =
  | "full_name"
  | "mobile"
  | "email"
  | "service_id"
  | "city"
  | "message"
  | "consent";
type Errors = Partial<Record<Field, string>>;
const subscribe = () => () => {};
const clientReady = () => true;
const serverReady = () => false;

function containsSensitiveText(text: string) {
  return (
    /\b[A-Z]{5}\d{4}[A-Z]\b/i.test(text) ||
    /\b\d{4}[ -]?\d{4}[ -]?\d{4}\b/.test(text) ||
    /[<>]/.test(text)
  );
}

const SOURCE_PATHS = { callback: "/", general: "/contact" } as const;
const FIELDS: readonly Field[] = [
  "full_name",
  "mobile",
  "email",
  "service_id",
  "city",
  "message",
  "consent",
];

export function InquiryForm({
  type,
  services,
  selected,
  sourcePath,
  policyVersion,
  className = "",
}: {
  type: InquiryType;
  services: Pick<ServiceSummary, "id" | "name">[];
  selected?: number;
  /** Canonical page path; required for service inquiries, fixed for the others. */
  sourcePath?: string;
  /** Privacy policy version the visitor is shown (from public settings). */
  policyVersion: number;
  className?: string;
}) {
  const id = useId();
  const [errors, setErrors] = useState<Errors>({});
  const [status, setStatus] = useState<
    "idle" | "sending" | "success" | "error"
  >("idle");
  const [feedback, setFeedback] = useState("");
  const [policy, setPolicy] = useState(policyVersion);
  // One token per submission: reused for retries of identical content so the
  // server stores it once; replaced when the visitor edits their answers.
  const attempt = useRef<{ token: string; signature: string } | null>(null);
  const hydrated = useSyncExternalStore(subscribe, clientReady, serverReady);
  const submitting = useRef(false);
  const callback = type === "callback";
  const lockedService =
    type === "service"
      ? services.find((service) => service.id === selected)
      : undefined;

  function fieldProps(field: Field) {
    return {
      id: `${id}-${field}`,
      name: field,
      "aria-invalid": Boolean(errors[field]),
      "aria-describedby": errors[field] ? `${id}-${field}-error` : undefined,
    };
  }

  function error(field: Field) {
    return (
      errors[field] && (
        <span className="field-error" id={`${id}-${field}-error`}>
          {errors[field]}
        </span>
      )
    );
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting.current) return;
    const form = event.currentTarget;
    const values = new FormData(form);
    const value = (field: string) => String(values.get(field) ?? "").trim();
    const next: Errors = {};
    const name = value("full_name");
    const mobile = value("mobile");
    const email = value("email");
    const service = value("service_id");
    const city = value("city");
    const message = value("message");

    if (name.length < 2 || name.length > 100)
      next.full_name = "Enter a name between 2 and 100 characters.";
    if (!/^(?:\+91\s?)?[6-9]\d{9}$/.test(mobile))
      next.mobile = "Enter a valid 10-digit mobile number.";
    if (
      email &&
      (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 254)
    )
      next.email = "Enter a valid email address.";
    if (
      (type !== "general" || service) &&
      !services.some((item) => String(item.id) === service)
    )
      next.service_id = "Choose the service you need.";
    if (city.length > 100) next.city = "Enter up to 100 characters.";
    if (type === "general" && !message)
      next.message = "Tell us how we can help.";
    if (message.length > 1000) next.message = "Enter up to 1000 characters.";
    for (const field of ["full_name", "email", "city", "message"] as const) {
      if (containsSensitiveText(value(field)))
        next[field] = "Use plain text and leave out identity numbers.";
    }
    if (!values.has("consent"))
      next.consent = "Please accept the privacy policy.";
    setErrors(next);
    if (Object.keys(next).length) {
      setStatus("error");
      const first = Object.keys(next)[0];
      window.requestAnimationFrame(
        () =>
          form.elements.namedItem(first) instanceof HTMLElement &&
          (form.elements.namedItem(first) as HTMLElement).focus(),
      );
      return;
    }
    if (value("website")) {
      setStatus("error");
      setFeedback("Please check your details and try again.");
      return;
    }

    const payload: Omit<InquiryPayload, "submission_token"> = {
      type,
      full_name: name,
      mobile,
      email: email || null,
      service_id: service ? Number(service) : null,
      city: city || null,
      message: message || null,
      source_path: sourcePath ?? SOURCE_PATHS[type as "callback" | "general"],
      consent: true,
      privacy_policy_version: policy,
    };
    const signature = JSON.stringify(payload);
    if (attempt.current?.signature !== signature) {
      attempt.current = { token: crypto.randomUUID(), signature };
    }

    submitting.current = true;
    setStatus("sending");
    setFeedback("");
    const result = await submitInquiry({
      submission_token: attempt.current.token,
      ...payload,
    });
    submitting.current = false;

    if (result.kind === "success") {
      attempt.current = null;
      form.reset();
      setErrors({});
      setFeedback(result.message);
      setStatus("success");
      return;
    }

    setStatus("error");
    if (result.kind === "validation") {
      const mapped: Errors = {};
      for (const field of FIELDS) {
        const first = result.errors[field]?.[0];
        if (first) mapped[field] = first;
      }
      setErrors(mapped);
      setFeedback(
        Object.keys(mapped).length
          ? "Please check your details and try again."
          : "We could not accept this inquiry. Please refresh the page and try again.",
      );
    } else if (result.kind === "policy_changed") {
      // New policy text: show the latest version and ask for consent again.
      const latest = await fetchPolicyVersion();
      if (latest) setPolicy(latest);
      const consent = form.elements.namedItem("consent");
      if (consent instanceof HTMLInputElement) consent.checked = false;
      setErrors({ consent: "Please review the updated Privacy Policy and accept it." });
      setFeedback(result.message);
    } else if (result.kind === "conflict") {
      attempt.current = null;
      setFeedback(result.message);
    } else if (result.kind === "throttled") {
      setFeedback(
        result.retryAfterSeconds
          ? `Too many requests. Please try again in about ${Math.ceil(result.retryAfterSeconds / 60)} minute(s).`
          : "Too many requests. Please try again shortly.",
      );
    } else if (result.kind === "rejected") {
      setFeedback(result.message);
    } else {
      setFeedback(
        "We could not send your inquiry right now. Your details are still here, so you can try again in a moment.",
      );
    }
  }

  return (
    <form
      className={`inquiry-form ${className}`}
      onSubmit={submit}
      noValidate
      aria-label={callback ? "Callback request" : "Inquiry form"}
    >
      <div className="form-heading">
        <span className="form-symbol">
          <Icon name={callback ? "phone" : "message"} />
        </span>
        <div>
          <h2>
            {callback
              ? "Get a free call back"
              : type === "service"
                ? "Request assistance"
                : "Send us an inquiry"}
          </h2>
          <p>
            {callback
              ? "Tell us what you need help with."
              : "Share a few details to get started."}
          </p>
        </div>
      </div>
      <fieldset className="form-fields" disabled={!hydrated}>
        <div className="form-field">
          <label htmlFor={`${id}-full_name`}>
            Full name <span>*</span>
          </label>
          <input
            {...fieldProps("full_name")}
            required
            maxLength={100}
            placeholder="Your name"
            autoComplete="name"
          />
          {error("full_name")}
        </div>
        <div className="form-field">
          <label htmlFor={`${id}-mobile`}>
            Mobile number <span>*</span>
          </label>
          <input
            {...fieldProps("mobile")}
            required
            type="tel"
            inputMode="tel"
            maxLength={14}
            placeholder="10-digit mobile number"
            autoComplete="tel"
          />
          {error("mobile")}
        </div>
        <div className="form-field">
          <label htmlFor={`${id}-service_id`}>
            Service {type !== "general" && <span>*</span>}
          </label>
          {lockedService ? (
            <>
              <input
                id={`${id}-service_id`}
                value={lockedService.name}
                readOnly
                aria-readonly="true"
              />
              <input type="hidden" name="service_id" value={lockedService.id} />
            </>
          ) : (
            <select
              {...fieldProps("service_id")}
              required={type !== "general"}
              defaultValue={selected ?? ""}
            >
              <option value="">
                {type === "general"
                  ? "Select a service (optional)"
                  : "Choose a service"}
              </option>
              {services.map((service) => (
                <option key={service.id} value={service.id}>
                  {service.name}
                </option>
              ))}
            </select>
          )}
          {error("service_id")}
        </div>
        {!callback && (
          <>
            <div className="form-field">
              <label htmlFor={`${id}-email`}>Email (optional)</label>
              <input
                {...fieldProps("email")}
                type="email"
                maxLength={254}
                placeholder="Your email address"
                autoComplete="email"
              />
              {error("email")}
            </div>
            <div className="form-field">
              <label htmlFor={`${id}-city`}>City / location (optional)</label>
              <input
                {...fieldProps("city")}
                maxLength={100}
                placeholder="Your city"
                autoComplete="address-level2"
              />
              {error("city")}
            </div>
            <div className="form-field">
              <label htmlFor={`${id}-message`}>
                Message {type === "general" ? <span>*</span> : "(optional)"}
              </label>
              <textarea
                {...fieldProps("message")}
                required={type === "general"}
                maxLength={1000}
                rows={3}
                placeholder="How can we help you?"
              />
              {error("message")}
            </div>
          </>
        )}
        <div className="honeypot" aria-hidden="true">
          <label htmlFor={`${id}-website`}>Website</label>
          <input
            id={`${id}-website`}
            name="website"
            tabIndex={-1}
            autoComplete="off"
          />
        </div>
        <div>
          <label className="consent">
            <input {...fieldProps("consent")} type="checkbox" required />
            <span>
              I agree to be contacted and accept the{" "}
              <Link href="/privacy-policy">Privacy Policy</Link>.
            </span>
          </label>
          {error("consent")}
        </div>
        <button
          className="button button-accent form-submit"
          type="submit"
          disabled={status === "sending"}
        >
          {status === "sending"
            ? "Submitting…"
            : callback
              ? "Request Call Back"
              : "Send Inquiry"}
          <Icon name="arrow" size={19} />
        </button>
        <p className="form-note">
          <Icon name="shield" size={17} />
          <span>
            Do not enter Aadhaar or PAN numbers, identity documents or other
            sensitive information.
          </span>
        </p>
        {status === "success" && (
          <p className="form-feedback success" role="status">
            <Icon name="check" size={20} /> {feedback}
          </p>
        )}
        {status === "error" && (
          <p className="form-feedback error" role="alert">
            {feedback || "Please check your details and try again."}
          </p>
        )}
      </fieldset>
      <noscript>
        <p className="form-note">
          Enable JavaScript to send an inquiry.
        </p>
      </noscript>
    </form>
  );
}
