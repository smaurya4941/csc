"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useId, useState, type FormEvent } from "react";
import { AdminApiError, AdminNetworkError } from "@/lib/admin/api";
import { useAdminSession } from "./AdminSession";

export function LoginForm() {
  const id = useId();
  const router = useRouter();
  const expired = useSearchParams().get("expired") === "1";
  const { state, login } = useAdminSession();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (state.status === "authenticated") router.replace("/admin");
  }, [state.status, router]);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const values = new FormData(event.currentTarget);
    setBusy(true);
    setError("");
    try {
      await login(String(values.get("email") ?? ""), String(values.get("password") ?? ""));
      router.replace("/admin");
    } catch (caught) {
      if (caught instanceof AdminApiError && caught.status === 429) {
        setError("Too many attempts. Please wait a minute and try again.");
      } else if (caught instanceof AdminApiError && caught.status === 422) {
        setError("Enter your email address and password.");
      } else if (caught instanceof AdminApiError && caught.status === 401) {
        setError("Invalid email or password.");
      } else if (caught instanceof AdminNetworkError) {
        setError("Could not reach the server. Check your connection and try again.");
      } else {
        setError("Sign-in failed. Please try again.");
      }
      setBusy(false);
    }
  }

  return (
    <form className="admin-card admin-login-card" onSubmit={submit} noValidate>
      <h1>Admin sign in</h1>
      <p className="admin-muted">Authorised Prachaar staff only.</p>
      {expired && !error && (
        <p className="admin-notice" role="status">
          Your session has ended. Please sign in again.
        </p>
      )}
      <label htmlFor={`${id}-email`}>Email</label>
      <input
        id={`${id}-email`}
        name="email"
        type="email"
        autoComplete="username"
        required
        maxLength={254}
        disabled={busy}
      />
      <label htmlFor={`${id}-password`}>Password</label>
      <input
        id={`${id}-password`}
        name="password"
        type="password"
        autoComplete="current-password"
        required
        maxLength={1024}
        disabled={busy}
      />
      {error && (
        <p className="admin-error" role="alert">
          {error}
        </p>
      )}
      <button className="admin-button" type="submit" disabled={busy}>
        {busy ? "Signing in…" : "Sign in"}
      </button>
    </form>
  );
}
