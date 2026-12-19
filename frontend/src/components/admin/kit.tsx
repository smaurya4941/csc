"use client";

/**
 * Small shared toolkit for the admin management screens: data loading with
 * pagination, form fields with inline errors, and consistent submit handling
 * (validation errors beside fields, session expiry, network failures).
 */

import Link from "next/link";
import {
  useCallback,
  useEffect,
  useId,
  useState,
  type ReactNode,
} from "react";
import {
  AdminApiError,
  AdminNetworkError,
  adminRequest,
} from "@/lib/admin/api";
import type { Meta, Paginated } from "@/lib/admin/types";
import { useAdminSession } from "./AdminSession";

export const dateFormatter = new Intl.DateTimeFormat("en-IN", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Asia/Kolkata",
});

export function formatDate(value: string | null | undefined): string {
  return value ? dateFormatter.format(new Date(value)) : "—";
}

export function slugify(value: string): string {
  return value
    .toLowerCase()
    .normalize("NFKD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 120);
}

/** Human message for a failed request (never shows server internals). */
export function describeError(error: unknown): string {
  if (error instanceof AdminNetworkError) {
    return "Could not reach the server. Check your connection and try again.";
  }
  if (error instanceof AdminApiError) {
    if (error.status === 403) return "You do not have permission to do this.";
    if (error.status === 404) return "That record no longer exists.";
    if (error.status === 429) return "Too many requests. Please wait a moment.";
    if (error.status === 409 || error.status === 422) {
      return error.body?.message ?? "The request could not be completed.";
    }
  }
  return "Something went wrong. Please try again.";
}

// ---- Loading lists ------------------------------------------------------

type ListState<T> = {
  loading: boolean;
  error: string;
  rows: T[];
  meta: Meta | null;
};

export function useList<T>(
  path: string,
  params: Record<string, string | number | undefined | null>,
) {
  const { expire } = useAdminSession();
  const [state, setState] = useState<ListState<T>>({
    loading: true,
    error: "",
    rows: [],
    meta: null,
  });
  const [tick, setTick] = useState(0);

  // Plain string, so it is a stable effect dependency.
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== "") {
      search.set(key, String(value));
    }
  }
  const query = search.toString();

  useEffect(() => {
    let cancelled = false;
    // Fetch from the API (external system) whenever the query changes.
    // eslint-disable-next-line react-hooks/set-state-in-effect
    setState((current) => ({ ...current, loading: true, error: "" }));
    adminRequest<Paginated<T>>("GET", `${path}?${query}`)
      .then((result) => {
        if (!cancelled) {
          setState({ loading: false, error: "", rows: result.data, meta: result.meta });
        }
      })
      .catch((error: unknown) => {
        if (cancelled) return;
        if (error instanceof AdminApiError && error.status === 401) {
          expire();
          return;
        }
        setState((current) => ({ ...current, loading: false, error: describeError(error) }));
      });
    return () => {
      cancelled = true;
    };
  }, [path, query, tick, expire]);

  const reload = useCallback(() => setTick((value) => value + 1), []);
  return { ...state, reload };
}

/** Loads one record (or nothing when `path` is null). */
export function useRecord<T>(path: string | null) {
  const { expire } = useAdminSession();
  const [state, setState] = useState<{ loading: boolean; error: string; data: T | null }>({
    loading: path !== null,
    error: "",
    data: null,
  });
  const [tick, setTick] = useState(0);

  useEffect(() => {
    if (path === null) return;
    let cancelled = false;
    // eslint-disable-next-line react-hooks/set-state-in-effect
    setState((current) => ({ ...current, loading: true, error: "" }));
    adminRequest<{ data: T }>("GET", path)
      .then((result) => {
        if (!cancelled) setState({ loading: false, error: "", data: result.data });
      })
      .catch((error: unknown) => {
        if (cancelled) return;
        if (error instanceof AdminApiError && error.status === 401) {
          expire();
          return;
        }
        setState({ loading: false, error: describeError(error), data: null });
      });
    return () => {
      cancelled = true;
    };
  }, [path, tick, expire]);

  const reload = useCallback(() => setTick((value) => value + 1), []);
  return { ...state, reload, setData: (data: T) => setState((s) => ({ ...s, data })) };
}

// ---- Submitting ---------------------------------------------------------

export type Notice = { ok: boolean; text: string } | null;

export function useSubmit() {
  const { expire } = useAdminSession();
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [notice, setNotice] = useState<Notice>(null);

  /** Runs a mutation; resolves with its result, or null when it failed. */
  const run = useCallback(
    async <T,>(action: () => Promise<T>, success?: string): Promise<T | null> => {
      setBusy(true);
      setErrors({});
      setNotice(null);
      try {
        const result = await action();
        if (success) setNotice({ ok: true, text: success });
        return result;
      } catch (error) {
        if (error instanceof AdminApiError && error.status === 401) {
          expire();
          return null;
        }
        if (error instanceof AdminApiError && error.status === 422) {
          setErrors(error.fieldErrors());
          setNotice({ ok: false, text: "Please fix the highlighted fields." });
        } else {
          setNotice({ ok: false, text: describeError(error) });
        }
        return null;
      } finally {
        setBusy(false);
      }
    },
    [expire],
  );

  return { busy, errors, notice, run, setNotice, setErrors };
}

// ---- Layout pieces ------------------------------------------------------

export function PageHeader({
  title,
  children,
}: {
  title: string;
  children?: ReactNode;
}) {
  return (
    <div className="admin-page-head">
      <h1>{title}</h1>
      <div className="admin-page-actions">{children}</div>
    </div>
  );
}

export function LinkButton({
  href,
  children,
  secondary,
}: {
  href: string;
  children: ReactNode;
  secondary?: boolean;
}) {
  return (
    <Link
      href={href}
      className={`admin-button admin-link-button${secondary ? " admin-button-secondary" : ""}`}
    >
      {children}
    </Link>
  );
}

export function NoticeBar({ notice }: { notice: Notice }) {
  if (!notice) return null;
  return (
    <p
      className={notice.ok ? "admin-notice" : "admin-error"}
      role={notice.ok ? "status" : "alert"}
    >
      {notice.text}
    </p>
  );
}

export function Pager({
  meta,
  onPage,
}: {
  meta: Meta | null;
  onPage: (page: number) => void;
}) {
  if (!meta || meta.last_page <= 1) return null;
  return (
    <nav className="admin-pager" aria-label="Pagination">
      <button
        className="admin-button admin-button-secondary"
        disabled={meta.current_page <= 1}
        onClick={() => onPage(meta.current_page - 1)}
      >
        Previous
      </button>
      <span>
        Page {meta.current_page} of {meta.last_page} · {meta.total} records
      </span>
      <button
        className="admin-button admin-button-secondary"
        disabled={meta.current_page >= meta.last_page}
        onClick={() => onPage(meta.current_page + 1)}
      >
        Next
      </button>
    </nav>
  );
}

/** Table state (loading / error / empty) wrapper used by every list. */
export function ListShell({
  loading,
  error,
  empty,
  onRetry,
  children,
}: {
  loading: boolean;
  error: string;
  empty: boolean;
  onRetry: () => void;
  children: ReactNode;
}) {
  if (error) {
    return (
      <div className="admin-card">
        <p className="admin-error" role="alert">
          {error}
        </p>
        <button className="admin-button" onClick={onRetry}>
          Try again
        </button>
      </div>
    );
  }
  return (
    <div className="admin-card" aria-busy={loading}>
      {loading && empty ? (
        <p className="admin-muted" role="status">
          Loading…
        </p>
      ) : empty ? (
        <p className="admin-muted">Nothing found.</p>
      ) : (
        <div className="admin-table-wrap" style={{ opacity: loading ? 0.6 : 1 }}>
          {children}
        </div>
      )}
    </div>
  );
}

export function StatusPill({ on, onLabel = "Active", offLabel = "Inactive" }: {
  on: boolean;
  onLabel?: string;
  offLabel?: string;
}) {
  return (
    <span className={`admin-badge ${on ? "admin-badge-completed" : "admin-badge-closed"}`}>
      {on ? onLabel : offLabel}
    </span>
  );
}

/** Two-step delete: the first click asks, the second confirms. */
export function DeleteButton({
  onConfirm,
  busy,
  label = "Delete",
}: {
  onConfirm: () => void;
  busy?: boolean;
  label?: string;
}) {
  const [asking, setAsking] = useState(false);
  if (!asking) {
    return (
      <button
        type="button"
        className="admin-button admin-button-danger-outline"
        onClick={() => setAsking(true)}
        disabled={busy}
      >
        {label}
      </button>
    );
  }
  return (
    <span className="admin-confirm" role="alertdialog" aria-label="Confirm deletion">
      <span>Delete permanently?</span>
      <button
        type="button"
        className="admin-button admin-button-danger"
        onClick={() => {
          setAsking(false);
          onConfirm();
        }}
        disabled={busy}
      >
        Yes, delete
      </button>
      <button
        type="button"
        className="admin-button admin-button-secondary"
        onClick={() => setAsking(false)}
      >
        Cancel
      </button>
    </span>
  );
}

// ---- Form fields --------------------------------------------------------

type BaseProps = {
  label: string;
  error?: string;
  hint?: string;
};

function FieldFrame({
  id,
  label,
  error,
  hint,
  children,
}: BaseProps & { id: string; children: ReactNode }) {
  return (
    <div className="admin-field">
      <label htmlFor={id}>{label}</label>
      {children}
      {hint && !error && (
        <span className="admin-hint" id={`${id}-hint`}>
          {hint}
        </span>
      )}
      {error && (
        <span className="admin-field-error" id={`${id}-error`}>
          {error}
        </span>
      )}
    </div>
  );
}

function describedBy(id: string, error?: string, hint?: string) {
  return error ? `${id}-error` : hint ? `${id}-hint` : undefined;
}

export function TextField({
  label,
  error,
  hint,
  value,
  onChange,
  type = "text",
  maxLength,
  required,
  multiline,
  rows = 4,
  placeholder,
  disabled,
}: BaseProps & {
  value: string;
  onChange: (value: string) => void;
  type?: "text" | "email" | "url" | "number" | "datetime-local" | "tel";
  maxLength?: number;
  required?: boolean;
  multiline?: boolean;
  rows?: number;
  placeholder?: string;
  disabled?: boolean;
}) {
  const id = useId();
  const common = {
    id,
    value,
    maxLength,
    required,
    placeholder,
    disabled,
    "aria-invalid": Boolean(error),
    "aria-describedby": describedBy(id, error, hint),
  };
  return (
    <FieldFrame id={id} label={label} error={error} hint={hint}>
      {multiline ? (
        <textarea {...common} rows={rows} onChange={(event) => onChange(event.target.value)} />
      ) : (
        <input {...common} type={type} onChange={(event) => onChange(event.target.value)} />
      )}
    </FieldFrame>
  );
}

export function SelectField({
  label,
  error,
  hint,
  value,
  onChange,
  options,
  emptyLabel,
  disabled,
}: BaseProps & {
  value: string;
  onChange: (value: string) => void;
  options: { value: string; label: string }[];
  /** Adds a leading option with an empty value. */
  emptyLabel?: string;
  disabled?: boolean;
}) {
  const id = useId();
  return (
    <FieldFrame id={id} label={label} error={error} hint={hint}>
      <select
        id={id}
        value={value}
        disabled={disabled}
        aria-invalid={Boolean(error)}
        aria-describedby={describedBy(id, error, hint)}
        onChange={(event) => onChange(event.target.value)}
      >
        {emptyLabel !== undefined && <option value="">{emptyLabel}</option>}
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </FieldFrame>
  );
}

export function CheckField({
  label,
  hint,
  checked,
  onChange,
}: {
  label: string;
  hint?: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
}) {
  const id = useId();
  return (
    <div className="admin-field admin-check">
      <input
        id={id}
        type="checkbox"
        checked={checked}
        onChange={(event) => onChange(event.target.checked)}
      />
      <label htmlFor={id}>
        {label}
        {hint && <span className="admin-hint"> {hint}</span>}
      </label>
    </div>
  );
}

/** Rows editor: add, remove and reorder items of an ordered list. */
export function ListEditor<T>({
  title,
  items,
  onChange,
  makeItem,
  max,
  addLabel,
  renderItem,
  error,
}: {
  title: string;
  items: T[];
  onChange: (items: T[]) => void;
  makeItem: () => T;
  max: number;
  addLabel: string;
  renderItem: (item: T, index: number, update: (patch: Partial<T>) => void) => ReactNode;
  error?: string;
}) {
  const update = (index: number, patch: Partial<T>) =>
    onChange(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));
  const move = (index: number, delta: number) => {
    const target = index + delta;
    if (target < 0 || target >= items.length) return;
    const next = [...items];
    [next[index], next[target]] = [next[target], next[index]];
    onChange(next);
  };

  return (
    <fieldset className="admin-list-editor">
      <legend>{title}</legend>
      {items.length === 0 && <p className="admin-muted">None yet.</p>}
      {items.map((item, index) => (
        <div className="admin-list-row" key={index}>
          <div className="admin-list-fields">
            {renderItem(item, index, (patch) => update(index, patch))}
          </div>
          <div className="admin-list-tools">
            <button type="button" className="admin-icon-button" aria-label={`Move ${title} item ${index + 1} up`} onClick={() => move(index, -1)} disabled={index === 0}>
              ↑
            </button>
            <button type="button" className="admin-icon-button" aria-label={`Move ${title} item ${index + 1} down`} onClick={() => move(index, 1)} disabled={index === items.length - 1}>
              ↓
            </button>
            <button type="button" className="admin-icon-button" aria-label={`Remove ${title} item ${index + 1}`} onClick={() => onChange(items.filter((_, i) => i !== index))}>
              ✕
            </button>
          </div>
        </div>
      ))}
      {error && <span className="admin-field-error">{error}</span>}
      <button
        type="button"
        className="admin-button admin-button-secondary"
        disabled={items.length >= max}
        onClick={() => onChange([...items, makeItem()])}
      >
        {addLabel}
      </button>
    </fieldset>
  );
}

/** Warn before leaving a page with unsaved edits. */
export function useUnsavedGuard(dirty: boolean) {
  useEffect(() => {
    if (!dirty) return;
    const handler = (event: BeforeUnloadEvent) => {
      event.preventDefault();
    };
    window.addEventListener("beforeunload", handler);
    return () => window.removeEventListener("beforeunload", handler);
  }, [dirty]);
}

export const ICON_KEYS = [
  "receipt", "chart", "edit", "factory", "food", "shop", "briefcase", "id", "card",
  "vote", "basket", "train", "file", "phone", "message", "mail", "pin", "clock",
  "shield", "book", "people", "star",
];

export const iconOptions = ICON_KEYS.map((key) => ({ value: key, label: key }));
