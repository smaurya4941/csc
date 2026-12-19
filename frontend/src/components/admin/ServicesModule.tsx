"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type {
  AdminCategory,
  AdminService,
  AdminServiceDetail,
  PriceType,
  RelatedServiceItem,
  ServiceDocumentItem,
  ServiceStepItem,
} from "@/lib/admin/types";
import {
  CheckField,
  DeleteButton,
  LinkButton,
  ListEditor,
  ListShell,
  NoticeBar,
  PageHeader,
  Pager,
  SelectField,
  StatusPill,
  TextField,
  iconOptions,
  slugify,
  useList,
  useRecord,
  useSubmit,
  useUnsavedGuard,
} from "./kit";

const PRICE_LABEL: Record<PriceType, string> = {
  fixed: "Fixed price",
  starting_from: "Starting from",
  contact_us: "Contact us",
};

function priceText(service: AdminService): string {
  if (service.price_type === "contact_us") return "Contact us";
  const amount = service.price_amount ? `₹${Number(service.price_amount).toLocaleString("en-IN")}` : "—";
  return `${service.price_type === "starting_from" ? "From " : ""}${amount}${service.price_unit ? ` ${service.price_unit}` : ""}`;
}

/** Categories as select options (first 50, the API page limit). */
function useCategoryOptions() {
  const list = useList<AdminCategory>("/admin/categories", { per_page: 50 });
  return list.rows.map((category) => ({ value: String(category.id), label: category.name }));
}

export function ServiceList() {
  const [q, setQ] = useState("");
  const [category, setCategory] = useState("");
  const [active, setActive] = useState("");
  const [page, setPage] = useState(1);
  const categories = useCategoryOptions();
  const list = useList<AdminService>("/admin/services", {
    q: q.trim() || undefined,
    category_id: category || undefined,
    is_active: active || undefined,
    page,
    per_page: 20,
  });
  const reset = <T,>(setter: (value: T) => void) => (value: T) => {
    setter(value);
    setPage(1);
  };

  return (
    <>
      <PageHeader title="Services">
        <LinkButton href="/admin/services/new">Add service</LinkButton>
      </PageHeader>
      <div className="admin-toolbar">
        <input type="search" placeholder="Search services" aria-label="Search services" value={q} maxLength={100} onChange={(event) => reset(setQ)(event.target.value)} />
        <select aria-label="Filter by category" value={category} onChange={(event) => reset(setCategory)(event.target.value)}>
          <option value="">All categories</option>
          {categories.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
        <select aria-label="Filter by status" value={active} onChange={(event) => reset(setActive)(event.target.value)}>
          <option value="">All statuses</option>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Category</th>
              <th>Price</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((service) => (
              <tr key={service.id}>
                <td>
                  <Link href={`/admin/services/edit?id=${service.id}`}>{service.name}</Link>
                  {service.is_featured && <span className="admin-badge admin-badge-new"> Featured</span>}
                </td>
                <td>{service.category?.name ?? "—"}</td>
                <td>{priceText(service)}</td>
                <td>
                  <StatusPill on={service.is_public} onLabel="Live" offLabel={service.is_active ? "Category hidden" : "Inactive"} />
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

type Form = {
  category_id: string;
  name: string;
  slug: string;
  short_description: string;
  description: string;
  icon_key: string;
  price_type: PriceType;
  price_amount: string;
  price_unit: string;
  price_note: string;
  turnaround: string;
  sort_order: string;
  is_active: boolean;
  is_featured: boolean;
  seo_title: string;
  seo_description: string;
  steps: ServiceStepItem[];
  required_documents: ServiceDocumentItem[];
  related_services: RelatedServiceItem[];
};

function toForm(service: AdminServiceDetail | null, categoryId: string): Form {
  return {
    category_id: service ? String(service.category_id) : categoryId,
    name: service?.name ?? "",
    slug: service?.slug ?? "",
    short_description: service?.short_description ?? "",
    description: service?.description ?? "",
    icon_key: service?.icon_key ?? "",
    price_type: service?.price_type ?? "contact_us",
    price_amount: service?.price_amount ?? "",
    price_unit: service?.price_unit ?? "",
    price_note: service?.price_note ?? "",
    turnaround: service?.turnaround ?? "",
    sort_order: String(service?.sort_order ?? 0),
    is_active: service?.is_active ?? false,
    is_featured: service?.is_featured ?? false,
    seo_title: service?.seo_title ?? "",
    seo_description: service?.seo_description ?? "",
    steps: service?.steps ?? [],
    required_documents: service?.required_documents ?? [],
    related_services: service?.related_services ?? [],
  };
}

function ServiceForm({ initial }: { initial: AdminServiceDetail | null }) {
  const router = useRouter();
  const { busy, errors, notice, run } = useSubmit();
  const categories = useCategoryOptions();
  const others = useList<AdminService>("/admin/services", { per_page: 50 });
  const [form, setForm] = useState<Form>(() => toForm(initial, ""));
  const [slugTouched, setSlugTouched] = useState(Boolean(initial));
  const [dirty, setDirty] = useState(false);
  useUnsavedGuard(dirty);

  const set = <K extends keyof Form>(key: K, value: Form[K]) => {
    setDirty(true);
    setForm((current) => ({ ...current, [key]: value }));
  };
  const priced = form.price_type !== "contact_us";
  const relatable = others.rows.filter(
    (row) => row.id !== initial?.id && !form.related_services.some((r) => r.service_id === row.id),
  );

  async function save(event: React.FormEvent) {
    event.preventDefault();
    const payload = {
      category_id: Number(form.category_id) || null,
      name: form.name,
      slug: form.slug,
      short_description: form.short_description,
      description: form.description,
      icon_key: form.icon_key || null,
      price_type: form.price_type,
      price_amount: priced ? form.price_amount || null : null,
      price_unit: priced ? form.price_unit || null : null,
      price_note: form.price_note || null,
      turnaround: form.turnaround || null,
      sort_order: Number(form.sort_order) || 0,
      is_active: form.is_active,
      is_featured: form.is_featured,
      seo_title: form.seo_title || null,
      seo_description: form.seo_description || null,
      steps: form.steps.map((step, index) => ({
        id: step.id,
        title: step.title,
        description: step.description || null,
        sort_order: index,
      })),
      required_documents: form.required_documents.map((doc, index) => ({
        id: doc.id,
        name: doc.name,
        note: doc.note || null,
        group_name: doc.group_name || null,
        sort_order: index,
      })),
      related_services: form.related_services.map((related, index) => ({
        service_id: related.service_id,
        sort_order: index,
      })),
    };
    const result = await run(
      () =>
        initial
          ? adminRequest<{ data: AdminServiceDetail }>("PATCH", `/admin/services/${initial.id}`, payload)
          : adminRequest<{ data: AdminServiceDetail }>("POST", "/admin/services", payload),
      "Service saved.",
    );
    if (result) {
      setDirty(false);
      if (initial) setForm(toForm(result.data, ""));
      else router.replace(`/admin/services/edit?id=${result.data.id}`);
    }
  }

  async function remove() {
    if (!initial) return;
    const done = await run(async () => {
      await adminRequest("DELETE", `/admin/services/${initial.id}`);
      return true;
    });
    if (done) router.replace("/admin/services");
  }

  return (
    <form className="admin-card admin-form admin-wide" onSubmit={save} noValidate>
      {initial && !initial.is_public && (
        <p className="admin-muted">
          This service is not visible on the website
          {initial.is_active ? " because its category is inactive." : " because it is inactive."}
        </p>
      )}
      <SelectField label="Category" value={form.category_id} emptyLabel="Choose a category" options={categories} error={errors.category_id} onChange={(value) => set("category_id", value)} />
      <TextField
        label="Name"
        value={form.name}
        required
        maxLength={120}
        error={errors.name}
        onChange={(value) => {
          set("name", value);
          if (!slugTouched) set("slug", slugify(value));
        }}
      />
      <TextField
        label="URL slug"
        value={form.slug}
        required
        maxLength={120}
        error={errors.slug}
        hint="Changing the slug or category keeps the old address working through a redirect."
        onChange={(value) => {
          setSlugTouched(true);
          set("slug", value);
        }}
      />
      <TextField label="Short description" value={form.short_description} required multiline rows={2} maxLength={500} error={errors.short_description} onChange={(value) => set("short_description", value)} />
      <TextField label="Detailed description" value={form.description} required multiline rows={8} maxLength={20000} error={errors.description} onChange={(value) => set("description", value)} />
      <SelectField label="Icon" value={form.icon_key} emptyLabel="Default icon" options={iconOptions} error={errors.icon_key} onChange={(value) => set("icon_key", value)} />

      <fieldset>
        <legend>Pricing</legend>
        <SelectField
          label="Price type"
          value={form.price_type}
          error={errors.price_type}
          options={(Object.keys(PRICE_LABEL) as PriceType[]).map((value) => ({ value, label: PRICE_LABEL[value] }))}
          onChange={(value) => set("price_type", value as PriceType)}
        />
        {priced && (
          <>
            <TextField label="Amount (₹)" type="number" value={form.price_amount} error={errors.price_amount} onChange={(value) => set("price_amount", value)} />
            <TextField label="Unit (optional)" value={form.price_unit} maxLength={40} placeholder="per application" error={errors.price_unit} onChange={(value) => set("price_unit", value)} />
          </>
        )}
        <TextField label="Price note (optional)" value={form.price_note} maxLength={500} error={errors.price_note} onChange={(value) => set("price_note", value)} />
        <TextField label="Turnaround time (optional)" value={form.turnaround} maxLength={120} placeholder="3–5 working days" error={errors.turnaround} onChange={(value) => set("turnaround", value)} />
      </fieldset>

      <ListEditor
        title="Process steps"
        items={form.steps}
        max={30}
        addLabel="Add step"
        makeItem={() => ({ title: "", description: "", sort_order: 0 })}
        onChange={(items) => set("steps", items)}
        error={errors.steps}
        renderItem={(item, index, update) => (
          <>
            <TextField label={`Step ${index + 1} title`} value={item.title} maxLength={160} error={errors[`steps.${index}.title`]} onChange={(value) => update({ title: value })} />
            <TextField label="Description" value={item.description ?? ""} multiline rows={2} maxLength={2000} error={errors[`steps.${index}.description`]} onChange={(value) => update({ description: value })} />
          </>
        )}
      />

      <ListEditor
        title="Required documents"
        items={form.required_documents}
        max={50}
        addLabel="Add document"
        makeItem={() => ({ name: "", note: "", group_name: "", sort_order: 0 })}
        onChange={(items) => set("required_documents", items)}
        error={errors.required_documents}
        renderItem={(item, index, update) => (
          <>
            <TextField label={`Document ${index + 1}`} value={item.name} maxLength={200} error={errors[`required_documents.${index}.name`]} onChange={(value) => update({ name: value })} />
            <TextField label="Note (optional)" value={item.note ?? ""} maxLength={500} error={errors[`required_documents.${index}.note`]} onChange={(value) => update({ note: value })} />
            <TextField label="Group (optional, e.g. Individual)" value={item.group_name ?? ""} maxLength={80} error={errors[`required_documents.${index}.group_name`]} onChange={(value) => update({ group_name: value })} />
          </>
        )}
      />
      <p className="admin-muted">
        Checklist labels only. Customers never upload documents or identity numbers through this website.
      </p>

      <fieldset className="admin-list-editor">
        <legend>Related services</legend>
        {form.related_services.length === 0 && <p className="admin-muted">None yet.</p>}
        {form.related_services.map((related, index) => (
          <div className="admin-list-row" key={related.service_id}>
            <div className="admin-list-fields">
              {related.name ?? others.rows.find((row) => row.id === related.service_id)?.name ?? `Service #${related.service_id}`}
              {related.is_public === false && <span className="admin-muted"> (not public)</span>}
            </div>
            <div className="admin-list-tools">
              <button type="button" className="admin-icon-button" aria-label={`Remove related service ${index + 1}`} onClick={() => set("related_services", form.related_services.filter((_, i) => i !== index))}>
                ✕
              </button>
            </div>
          </div>
        ))}
        {errors.related_services && <span className="admin-field-error">{errors.related_services}</span>}
        <SelectField
          label="Add a related service"
          value=""
          emptyLabel="Choose…"
          options={relatable.map((row) => ({ value: String(row.id), label: row.name }))}
          disabled={form.related_services.length >= 20}
          onChange={(value) => {
            const row = others.rows.find((r) => String(r.id) === value);
            if (row) set("related_services", [...form.related_services, { service_id: row.id, name: row.name, sort_order: form.related_services.length }]);
          }}
        />
      </fieldset>

      <TextField label="Display order" type="number" value={form.sort_order} error={errors.sort_order} onChange={(value) => set("sort_order", value)} />
      <CheckField label="Active (visible on the website)" checked={form.is_active} onChange={(value) => set("is_active", value)} />
      <CheckField label="Featured on the home page" checked={form.is_featured} onChange={(value) => set("is_featured", value)} />
      <fieldset>
        <legend>Search engine text (optional)</legend>
        <TextField label="SEO title" value={form.seo_title} maxLength={160} error={errors.seo_title} onChange={(value) => set("seo_title", value)} />
        <TextField label="SEO description" multiline rows={3} value={form.seo_description} maxLength={320} error={errors.seo_description} onChange={(value) => set("seo_description", value)} />
      </fieldset>

      {initial && (
        <section>
          <h2>FAQs for this service</h2>
          {initial.faqs.length === 0 ? (
            <p className="admin-muted">No FAQs linked yet.</p>
          ) : (
            <ul>
              {initial.faqs.map((faq) => (
                <li key={faq.id}>
                  <Link href={`/admin/faqs/edit?id=${faq.id}`}>{faq.question}</Link> {faq.is_active ? "" : "(inactive)"}
                </li>
              ))}
            </ul>
          )}
          <LinkButton href={`/admin/faqs/new?service_id=${initial.id}`} secondary>
            Add FAQ
          </LinkButton>
        </section>
      )}

      <NoticeBar notice={notice} />
      <div className="admin-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save service"}
        </button>
        <LinkButton href="/admin/services" secondary>
          Back to list
        </LinkButton>
        {initial && <DeleteButton busy={busy} onConfirm={remove} />}
      </div>
    </form>
  );
}

export function ServiceEditor() {
  const id = useSearchParams().get("id");
  const valid = id !== null && /^\d+$/.test(id);
  const record = useRecord<AdminServiceDetail>(valid ? `/admin/services/${id}` : null);

  if (id !== null && !valid) return <p className="admin-error">Invalid service.</p>;
  return (
    <>
      <PageHeader title={id ? "Edit service" : "New service"} />
      {id ? (
        record.error ? (
          <div className="admin-card">
            <p className="admin-error" role="alert">
              {record.error}
            </p>
          </div>
        ) : record.data ? (
          <ServiceForm initial={record.data} />
        ) : (
          <p className="admin-muted" role="status">
            Loading…
          </p>
        )
      ) : (
        <ServiceForm initial={null} />
      )}
    </>
  );
}
