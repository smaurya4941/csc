"use client";

import { useId, useState, type FormEvent } from "react";
import { AdminApiError, AdminNetworkError, adminRequest } from "@/lib/admin/api";
import { useAdminSession } from "./AdminSession";

type Fields = "current_password" | "password" | "password_confirmation";

export function ChangePasswordForm() {
  const id = useId();
  const { expire } = useAdminSession();
  const [errors, setErrors] = useState<Partial<Record<Fields, string>>>({});
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const form = event.currentTarget;
    const values = new FormData(form);
    const field = (name: Fields) => String(values.get(name) ?? "");
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      await adminRequest("PATCH", "/admin/password", {
        current_password: field("current_password"),
        password: field("password"),
        password_confirmation: field("password_confirmation"),
      });
      form.reset();
      setMessage({ ok: true, text: "Your password has been changed. Other devices were signed out." });
    } catch (caught) {
      if (caught instanceof AdminApiError && caught.status === 401) {
        expire();
        return;
      }
      if (caught instanceof AdminApiError && caught.status === 422) {
        setErrors(caught.fieldErrors());
        setMessage({ ok: false, text: "Please fix the highlighted fields." });
      } else if (caught instanceof AdminApiError && caught.status === 429) {
        setMessage({ ok: false, text: "Too many attempts. Please wait a minute and try again." });
      } else if (caught instanceof AdminNetworkError) {
        setMessage({ ok: false, text: "Could not reach the server. Your input is kept; try again." });
      } else {
        setMessage({ ok: false, text: "The password could not be changed. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  const input = (name: Fields, label: string, autoComplete: string) => (
    <>
      <label htmlFor={`${id}-${name}`}>{label}</label>
      <input
        id={`${id}-${name}`}
        name={name}
        type="password"
        autoComplete={autoComplete}
        required
        maxLength={1024}
        aria-invalid={Boolean(errors[name])}
        aria-describedby={errors[name] ? `${id}-${name}-error` : undefined}
        disabled={busy}
      />
      {errors[name] && (
        <span className="admin-field-error" id={`${id}-${name}-error`}>
          {errors[name]}
        </span>
      )}
    </>
  );

  return (
    <form className="admin-card admin-form" onSubmit={submit} noValidate>
      <h2>Change password</h2>
      <p className="admin-muted">
        Use at least 12 characters with upper and lower case letters and a number.
      </p>
      {input("current_password", "Current password", "current-password")}
      {input("password", "New password", "new-password")}
      {input("password_confirmation", "Confirm new password", "new-password")}
      {message && (
        <p className={message.ok ? "admin-notice" : "admin-error"} role={message.ok ? "status" : "alert"}>
          {message.text}
        </p>
      )}
      <button className="admin-button" type="submit" disabled={busy}>
        {busy ? "Saving…" : "Change password"}
      </button>
    </form>
  );
}
