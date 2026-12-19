"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { AdminCategory, AdminFaq, AdminService } from "@/lib/admin/types";
import {
  CheckField,
  DeleteButton,
  LinkButton,
  ListShell,
  NoticeBar,
  PageHeader,
  Pager,
  SelectField,
  StatusPill,
  TextField,
  useList,
  useRecord,
  useSubmit,
  useUnsavedGuard,
} from "./kit";

export function FaqList() {
  const [q, setQ] = useState("");
  const [active, setActive] = useState("");
  const [page, setPage] = useState(1);
  const list = useList<AdminFaq>("/admin/faqs", {
    q: q.trim() || undefined,
    is_active: active || undefined,
    page,
    per_page: 20,
  });

  return (
    <>
      <PageHeader title="FAQs">
        <LinkButton href="/admin/faqs/new">Add FAQ</LinkButton>
      </PageHeader>
      <div className="admin-toolbar">
        <input
          type="search"
          placeholder="Search questions"
          aria-label="Search questions"
          value={q}
          maxLength={100}
          onChange={(event) => {
            setQ(event.target.value);
            setPage(1);
          }}
        />
        <select
          aria-label="Filter by status"
          value={active}
          onChange={(event) => {
            setActive(event.target.value);
            setPage(1);
          }}
        >
          <option value="">All statuses</option>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Question</th>
              <th>Applies to</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((faq) => (
              <tr key={faq.id}>
                <td>
                  <Link href={`/admin/faqs/edit?id=${faq.id}`}>{faq.question}</Link>
                </td>
                <td>{faq.service_name ?? faq.category?.name ?? "General"}</td>
                <td>
                  <StatusPill on={faq.is_active} />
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

type Scope = "general" | "category" | "service";
type Form = {
  question: string;
  answer: string;
  scope: Scope;
  category_id: string;
  service_id: string;
  sort_order: string;
  is_active: boolean;
};

function initialForm(faq: AdminFaq | null, presetService: string): Form {
  if (!faq) {
    return {
      question: "",
      answer: "",
      scope: presetService ? "service" : "general",
      category_id: "",
      service_id: presetService,
      sort_order: "0",
      is_active: false,
    };
  }
  return {
    question: faq.question,
    answer: faq.answer,
    scope: faq.service_id ? "service" : faq.category_id ? "category" : "general",
    category_id: faq.category_id ? String(faq.category_id) : "",
    service_id: faq.service_id ? String(faq.service_id) : "",
    sort_order: String(faq.sort_order),
    is_active: faq.is_active,
  };
}

function FaqForm({ initial, presetService }: { initial: AdminFaq | null; presetService: string }) {
  const router = useRouter();
  const { busy, errors, notice, run } = useSubmit();
  const categories = useList<AdminCategory>("/admin/categories", { per_page: 50 });
  const services = useList<AdminService>("/admin/services", { per_page: 50 });
  const [form, setForm] = useState<Form>(() => initialForm(initial, presetService));
  const [dirty, setDirty] = useState(false);
  useUnsavedGuard(dirty);

  const set = <K extends keyof Form>(key: K, value: Form[K]) => {
    setDirty(true);
    setForm((current) => ({ ...current, [key]: value }));
  };

  async function save(event: React.FormEvent) {
    event.preventDefault();
    const payload = {
      question: form.question,
      answer: form.answer,
      category_id: form.scope === "category" ? Number(form.category_id) || null : null,
      service_id: form.scope === "service" ? Number(form.service_id) || null : null,
      sort_order: Number(form.sort_order) || 0,
      is_active: form.is_active,
    };
    const result = await run(
      () =>
        initial
          ? adminRequest<{ data: AdminFaq }>("PATCH", `/admin/faqs/${initial.id}`, payload)
          : adminRequest<{ data: AdminFaq }>("POST", "/admin/faqs", payload),
      "FAQ saved.",
    );
    if (result) {
      setDirty(false);
      if (!initial) router.replace(`/admin/faqs/edit?id=${result.data.id}`);
    }
  }

  async function remove() {
    if (!initial) return;
    const done = await run(async () => {
      await adminRequest("DELETE", `/admin/faqs/${initial.id}`);
      return true;
    });
    if (done) router.replace("/admin/faqs");
  }

  return (
    <form className="admin-card admin-form admin-wide" onSubmit={save} noValidate>
      <TextField label="Question" value={form.question} required maxLength={255} error={errors.question} onChange={(value) => set("question", value)} />
      <TextField label="Answer" value={form.answer} required multiline rows={6} maxLength={20000} error={errors.answer} onChange={(value) => set("answer", value)} />
      <SelectField
        label="Applies to"
        value={form.scope}
        options={[
          { value: "general", label: "General (FAQ page only)" },
          { value: "category", label: "A category" },
          { value: "service", label: "A service" },
        ]}
        onChange={(value) => set("scope", value as Scope)}
      />
      {form.scope === "category" && (
        <SelectField label="Category" value={form.category_id} emptyLabel="Choose a category" error={errors.category_id} options={categories.rows.map((c) => ({ value: String(c.id), label: c.name }))} onChange={(value) => set("category_id", value)} />
      )}
      {form.scope === "service" && (
        <SelectField label="Service" value={form.service_id} emptyLabel="Choose a service" error={errors.service_id} options={services.rows.map((s) => ({ value: String(s.id), label: s.name }))} onChange={(value) => set("service_id", value)} />
      )}
      <TextField label="Display order" type="number" value={form.sort_order} error={errors.sort_order} onChange={(value) => set("sort_order", value)} />
      <CheckField label="Active (visible on the website)" checked={form.is_active} onChange={(value) => set("is_active", value)} />
      <NoticeBar notice={notice} />
      <div className="admin-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save FAQ"}
        </button>
        <LinkButton href="/admin/faqs" secondary>
          Back to list
        </LinkButton>
        {initial && <DeleteButton busy={busy} onConfirm={remove} />}
      </div>
    </form>
  );
}

export function FaqEditor() {
  const params = useSearchParams();
  const id = params.get("id");
  const preset = params.get("service_id") ?? "";
  const valid = id !== null && /^\d+$/.test(id);
  const record = useRecord<AdminFaq>(valid ? `/admin/faqs/${id}` : null);

  if (id !== null && !valid) return <p className="admin-error">Invalid FAQ.</p>;
  return (
    <>
      <PageHeader title={id ? "Edit FAQ" : "New FAQ"} />
      {id ? (
        record.error ? (
          <div className="admin-card">
            <p className="admin-error" role="alert">
              {record.error}
            </p>
          </div>
        ) : record.data ? (
          <FaqForm initial={record.data} presetService="" />
        ) : (
          <p className="admin-muted" role="status">
            Loading…
          </p>
        )
      ) : (
        <FaqForm initial={null} presetService={/^\d+$/.test(preset) ? preset : ""} />
      )}
    </>
  );
}
