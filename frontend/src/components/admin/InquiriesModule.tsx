"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { InquiryDetail, InquiryNote, InquiryStatus, InquirySummary, AdminService } from "@/lib/admin/types";
import {
  LinkButton,
  ListShell,
  NoticeBar,
  PageHeader,
  Pager,
  TextField,
  formatDate,
  useList,
  useRecord,
  useSubmit,
} from "./kit";

export const STATUS_LABEL: Record<InquiryStatus, string> = {
  new: "New",
  contacted: "Contacted",
  in_progress: "In progress",
  completed: "Completed",
  closed: "Closed",
};
const TYPE_LABEL = { service: "Service", callback: "Callback", general: "General" };

/** Forward-only workflow, mirrored from the API (which enforces it). */
const NEXT: Record<InquiryStatus, InquiryStatus[]> = {
  new: ["contacted", "closed"],
  contacted: ["in_progress", "closed"],
  in_progress: ["completed", "closed"],
  completed: [],
  closed: [],
};

export function StatusBadge({ status }: { status: InquiryStatus }) {
  return <span className={`admin-badge admin-badge-${status}`}>{STATUS_LABEL[status]}</span>;
}

export function InquiryList() {
  const [q, setQ] = useState("");
  const [status, setStatus] = useState("");
  const [service, setService] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [page, setPage] = useState(1);
  const services = useList<AdminService>("/admin/services", { per_page: 50 });
  const rangeError = from && to && to < from ? "The end date is before the start date." : "";
  const list = useList<InquirySummary>("/admin/inquiries", {
    q: q.trim() || undefined,
    status: status || undefined,
    service_id: service || undefined,
    date_from: from || undefined,
    date_to: rangeError ? undefined : to || undefined,
    page,
    per_page: 20,
  });
  const reset = (setter: (value: string) => void) => (value: string) => {
    setter(value);
    setPage(1);
  };

  return (
    <>
      <PageHeader title="Inquiries" />
      <div className="admin-toolbar">
        <input type="search" placeholder="Search name or mobile" aria-label="Search name or mobile" value={q} maxLength={100} onChange={(event) => reset(setQ)(event.target.value)} />
        <select aria-label="Filter by status" value={status} onChange={(event) => reset(setStatus)(event.target.value)}>
          <option value="">All statuses</option>
          {(Object.keys(STATUS_LABEL) as InquiryStatus[]).map((value) => (
            <option key={value} value={value}>
              {STATUS_LABEL[value]}
            </option>
          ))}
        </select>
        <select aria-label="Filter by service" value={service} onChange={(event) => reset(setService)(event.target.value)}>
          <option value="">All services</option>
          {services.rows.map((row) => (
            <option key={row.id} value={row.id}>
              {row.name}
            </option>
          ))}
        </select>
        <label className="admin-inline-label">
          From <input type="date" value={from} onChange={(event) => reset(setFrom)(event.target.value)} />
        </label>
        <label className="admin-inline-label">
          To <input type="date" value={to} onChange={(event) => reset(setTo)(event.target.value)} />
        </label>
      </div>
      {rangeError && (
        <p className="admin-error" role="alert">
          {rangeError}
        </p>
      )}
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Received</th>
              <th>Name</th>
              <th>Mobile</th>
              <th>Type</th>
              <th>Service</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((inquiry) => (
              <tr key={inquiry.id}>
                <td>{formatDate(inquiry.created_at)}</td>
                <td>
                  {/* Text only: React escapes submitted values. */}
                  <Link href={`/admin/inquiries/view?id=${inquiry.id}`}>{inquiry.full_name}</Link>
                </td>
                <td>{inquiry.mobile}</td>
                <td>{TYPE_LABEL[inquiry.type]}</td>
                <td>{inquiry.service_name ?? "—"}</td>
                <td>
                  <StatusBadge status={inquiry.status} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </ListShell>
      <Pager meta={list.meta} onPage={setPage} />
    </>
  );
}

function Notes({ inquiryId }: { inquiryId: number }) {
  const [page, setPage] = useState(1);
  const notes = useList<InquiryNote>(`/admin/inquiries/${inquiryId}/notes`, { page, per_page: 20 });
  const { busy, errors, notice, run } = useSubmit();
  const [body, setBody] = useState("");

  async function add(event: React.FormEvent) {
    event.preventDefault();
    const created = await run(
      () => adminRequest<{ data: InquiryNote }>("POST", `/admin/inquiries/${inquiryId}/notes`, { body }),
      "Note added.",
    );
    if (created) {
      setBody("");
      // Notes are oldest first: jump to the last page to show the new note.
      const last = Math.max(1, Math.ceil(((notes.meta?.total ?? 0) + 1) / 20));
      if (last === page) notes.reload();
      else setPage(last);
    }
  }

  return (
    <section className="admin-card" aria-labelledby="notes-heading">
      <h2 id="notes-heading">Internal notes</h2>
      <p className="admin-muted">Visible to staff only. Do not record Aadhaar, PAN or other identity numbers.</p>
      {notes.error ? (
        <p className="admin-error" role="alert">
          {notes.error}
        </p>
      ) : notes.rows.length === 0 ? (
        <p className="admin-muted">{notes.loading ? "Loading…" : "No notes yet."}</p>
      ) : (
        <ul className="admin-notes">
          {notes.rows.map((note) => (
            <li key={note.id}>
              <p>{note.body}</p>
              <small>
                {note.author.name} · {formatDate(note.created_at)}
              </small>
            </li>
          ))}
        </ul>
      )}
      <Pager meta={notes.meta} onPage={setPage} />
      <form className="admin-form admin-wide" onSubmit={add} noValidate>
        <TextField label="Add a note" value={body} multiline rows={3} maxLength={2000} error={errors.body} onChange={setBody} />
        <NoticeBar notice={notice} />
        <button className="admin-button" type="submit" disabled={busy || body.trim() === ""}>
          {busy ? "Adding…" : "Add note"}
        </button>
      </form>
    </section>
  );
}

function Detail({ initial }: { initial: InquiryDetail }) {
  const [inquiry, setInquiry] = useState(initial);
  const { busy, notice, run } = useSubmit();
  const digits = inquiry.mobile.replace(/\D/g, "");

  async function move(status: InquiryStatus) {
    const result = await run(
      () => adminRequest<{ data: InquiryDetail }>("PATCH", `/admin/inquiries/${inquiry.id}/status`, { status }),
      `Marked as ${STATUS_LABEL[status].toLowerCase()}.`,
    );
    if (result) setInquiry(result.data);
  }

  const rows: [string, string][] = [
    ["Received", formatDate(inquiry.created_at)],
    ["Type", TYPE_LABEL[inquiry.type]],
    ["Name", inquiry.full_name],
    ["Mobile", inquiry.mobile],
    ["Email", inquiry.email ?? "—"],
    ["City", inquiry.city ?? "—"],
    ["Service", inquiry.service_name ?? "—"],
    ["Message", inquiry.message ?? "—"],
    ["Submitted from", inquiry.source_path],
    ["Privacy consent", `${formatDate(inquiry.consent_at)} (policy v${inquiry.privacy_policy_version})`],
    ["Status last changed", formatDate(inquiry.status_changed_at)],
  ];

  return (
    <>
      <section className="admin-card">
        <div className="admin-actions">
          <StatusBadge status={inquiry.status} />
          <a className="admin-button admin-link-button" href={`tel:${inquiry.mobile}`}>
            Call
          </a>
          <a className="admin-button admin-link-button admin-button-secondary" href={`https://wa.me/${digits}`} target="_blank" rel="noopener noreferrer">
            WhatsApp
          </a>
        </div>
        <dl className="admin-details">
          {rows.map(([label, value]) => (
            <div key={label}>
              <dt>{label}</dt>
              {/* Text only: submitted values are never rendered as HTML. */}
              <dd>{value}</dd>
            </div>
          ))}
        </dl>
      </section>
      <section className="admin-card">
        <h2>Update status</h2>
        {NEXT[inquiry.status].length === 0 ? (
          <p className="admin-muted">This inquiry is {STATUS_LABEL[inquiry.status].toLowerCase()}; no further changes are possible.</p>
        ) : (
          <div className="admin-actions">
            {NEXT[inquiry.status].map((status) => (
              <button key={status} className={`admin-button${status === "closed" ? " admin-button-secondary" : ""}`} disabled={busy} onClick={() => void move(status)}>
                Mark as {STATUS_LABEL[status].toLowerCase()}
              </button>
            ))}
          </div>
        )}
        <NoticeBar notice={notice} />
      </section>
      <Notes inquiryId={inquiry.id} />
    </>
  );
}

export function InquiryView() {
  const id = useSearchParams().get("id");
  const valid = id !== null && /^\d+$/.test(id);
  const record = useRecord<InquiryDetail>(valid ? `/admin/inquiries/${id}` : null);

  return (
    <>
      <PageHeader title="Inquiry">
        <LinkButton href="/admin/inquiries" secondary>
          Back to inquiries
        </LinkButton>
      </PageHeader>
      {!valid ? (
        <p className="admin-error">Invalid inquiry.</p>
      ) : record.error ? (
        <div className="admin-card">
          <p className="admin-error" role="alert">
            {record.error}
          </p>
        </div>
      ) : record.data ? (
        <Detail initial={record.data} />
      ) : (
        <p className="admin-muted" role="status">
          Loading…
        </p>
      )}
    </>
  );
}
