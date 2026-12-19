"use client";

import Link from "next/link";
import { useCallback, useEffect, useState } from "react";
import { AdminApiError, adminRequest } from "@/lib/admin/api";
import type { Dashboard, InquiryStatus } from "@/lib/admin/types";
import { useAdminSession } from "./AdminSession";

const STATUS_LABEL: Record<InquiryStatus, string> = {
  new: "New",
  contacted: "Contacted",
  in_progress: "In progress",
  completed: "Completed",
  closed: "Closed",
};
const TYPE_LABEL = { service: "Service", callback: "Callback", general: "General" };

const formatter = new Intl.DateTimeFormat("en-IN", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Asia/Kolkata",
});

export function DashboardView() {
  const { expire } = useAdminSession();
  const [data, setData] = useState<Dashboard | null>(null);
  const [failed, setFailed] = useState(false);

  const load = useCallback(async () => {
    setFailed(false);
    try {
      const result = await adminRequest<{ data: Dashboard }>(
        "GET",
        "/admin/dashboard",
      );
      setData(result.data);
    } catch (error) {
      if (error instanceof AdminApiError && error.status === 401) expire();
      else setFailed(true);
    }
  }, [expire]);

  useEffect(() => {
    // Fetch on mount from the API (external system).
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void load();
  }, [load]);

  if (failed) {
    return (
      <div className="admin-card">
        <h2>Dashboard unavailable</h2>
        <p className="admin-muted">We could not load the summary.</p>
        <button className="admin-button" onClick={() => void load()}>
          Try again
        </button>
      </div>
    );
  }

  const stats: [string, number | undefined][] = [
    ["New inquiries", data?.new_inquiries],
    ["Total inquiries", data?.total_inquiries],
    ["Active services", data?.active_services],
    ["Published articles", data?.published_blogs],
  ];

  return (
    <>
      <h1>Dashboard</h1>
      <nav className="admin-quick" aria-label="Quick actions">
        <Link href="/admin/services/new" className="admin-button admin-link-button">
          Add service
        </Link>
        <Link href="/admin/blogs/new" className="admin-button admin-link-button admin-button-secondary">
          Write blog post
        </Link>
        <Link href="/admin/inquiries" className="admin-button admin-link-button admin-button-secondary">
          All inquiries
        </Link>
      </nav>
      <section className="admin-stats" aria-label="Summary">
        {stats.map(([label, value]) => (
          <div className="admin-card admin-stat" key={label}>
            <span>{label}</span>
            <strong aria-busy={value === undefined}>{value ?? "—"}</strong>
          </div>
        ))}
      </section>
      <section className="admin-card" aria-labelledby="latest-inquiries">
        <h2 id="latest-inquiries">Latest inquiries</h2>
        {!data ? (
          <p className="admin-muted" role="status">
            Loading…
          </p>
        ) : data.latest_inquiries.length === 0 ? (
          <p className="admin-muted">No inquiries yet.</p>
        ) : (
          <div className="admin-table-wrap">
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
                {data.latest_inquiries.map((inquiry) => (
                  <tr key={inquiry.id}>
                    <td>{formatter.format(new Date(inquiry.created_at))}</td>
                    {/* Text content only: React escapes all submitted values. */}
                    <td>
                      <Link href={`/admin/inquiries/view?id=${inquiry.id}`}>{inquiry.full_name}</Link>
                    </td>
                    <td>{inquiry.mobile}</td>
                    <td>{TYPE_LABEL[inquiry.type]}</td>
                    <td>{inquiry.service_name ?? "—"}</td>
                    <td>
                      <span className={`admin-badge admin-badge-${inquiry.status}`}>
                        {STATUS_LABEL[inquiry.status]}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </>
  );
}
