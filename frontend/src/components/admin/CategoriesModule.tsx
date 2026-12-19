"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { AdminCategory } from "@/lib/admin/types";
import { ImageField } from "./MediaModule";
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
  iconOptions,
  slugify,
  useList,
  useRecord,
  useSubmit,
  useUnsavedGuard,
} from "./kit";

export function CategoryList() {
  const [q, setQ] = useState("");
  const [active, setActive] = useState("");
  const [page, setPage] = useState(1);
  const list = useList<AdminCategory>("/admin/categories", {
    q: q.trim() || undefined,
    is_active: active || undefined,
    page,
    per_page: 20,
  });

  return (
    <>
      <PageHeader title="Categories">
        <LinkButton href="/admin/categories/new">Add category</LinkButton>
      </PageHeader>
      <div className="admin-toolbar">
        <input
          type="search"
          placeholder="Search categories"
          aria-label="Search categories"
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
              <th>Order</th>
              <th>Name</th>
              <th>Address</th>
              <th>Services</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((category) => (
              <tr key={category.id}>
                <td>{category.sort_order}</td>
                <td>
                  <Link href={`/admin/categories/edit?id=${category.id}`}>{category.name}</Link>
                  {category.is_featured && <span className="admin-badge admin-badge-new"> Featured</span>}
                </td>
                <td>{category.path}</td>
                <td>{category.services_count ?? 0}</td>
                <td>
                  <StatusPill on={category.is_active} />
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
  name: string;
  slug: string;
  description: string;
  icon_key: string;
  image_id: number | null;
  sort_order: string;
  is_active: boolean;
  is_featured: boolean;
  seo_title: string;
  seo_description: string;
};

const blank: Form = {
  name: "",
  slug: "",
  description: "",
  icon_key: "",
  image_id: null,
  sort_order: "0",
  is_active: false,
  is_featured: false,
  seo_title: "",
  seo_description: "",
};

function toForm(category: AdminCategory): Form {
  return {
    name: category.name,
    slug: category.slug,
    description: category.description,
    icon_key: category.icon_key ?? "",
    image_id: category.image_id,
    sort_order: String(category.sort_order),
    is_active: category.is_active,
    is_featured: category.is_featured,
    seo_title: category.seo_title ?? "",
    seo_description: category.seo_description ?? "",
  };
}

function CategoryForm({ initial }: { initial: AdminCategory | null }) {
  const router = useRouter();
  const { busy, errors, notice, run } = useSubmit();
  const [form, setForm] = useState<Form>(() => (initial ? toForm(initial) : blank));
  const [slugTouched, setSlugTouched] = useState(Boolean(initial));
  const [dirty, setDirty] = useState(false);
  useUnsavedGuard(dirty);

  const set = <K extends keyof Form>(key: K, value: Form[K]) => {
    setDirty(true);
    setForm((current) => ({ ...current, [key]: value }));
  };

  async function save(event: React.FormEvent) {
    event.preventDefault();
    const payload = {
      ...form,
      icon_key: form.icon_key || null,
      sort_order: Number(form.sort_order) || 0,
      seo_title: form.seo_title || null,
      seo_description: form.seo_description || null,
    };
    const result = await run(
      () =>
        initial
          ? adminRequest<{ data: AdminCategory }>("PATCH", `/admin/categories/${initial.id}`, payload)
          : adminRequest<{ data: AdminCategory }>("POST", "/admin/categories", payload),
      "Category saved.",
    );
    if (result) {
      setDirty(false);
      if (!initial) router.replace(`/admin/categories/edit?id=${result.data.id}`);
    }
  }

  async function remove() {
    if (!initial) return;
    const done = await run(async () => {
      await adminRequest("DELETE", `/admin/categories/${initial.id}`);
      return true;
    });
    if (done) router.replace("/admin/categories");
  }

  return (
    <form className="admin-card admin-form admin-wide" onSubmit={save} noValidate>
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
        hint="Lowercase letters, numbers and hyphens. Changing it keeps the old address working through a redirect."
        onChange={(value) => {
          setSlugTouched(true);
          set("slug", value);
        }}
      />
      <TextField
        label="Description"
        value={form.description}
        required
        multiline
        maxLength={20000}
        error={errors.description}
        onChange={(value) => set("description", value)}
      />
      <SelectField
        label="Icon"
        value={form.icon_key}
        emptyLabel="Default icon"
        options={iconOptions}
        error={errors.icon_key}
        onChange={(value) => set("icon_key", value)}
      />
      <ImageField label="Category image" value={form.image_id} error={errors.image_id} onChange={(id) => set("image_id", id)} />
      <TextField label="Display order" type="number" value={form.sort_order} error={errors.sort_order} onChange={(value) => set("sort_order", value)} />
      <CheckField label="Active (visible on the website)" checked={form.is_active} onChange={(value) => set("is_active", value)} />
      <CheckField label="Featured on the home page" checked={form.is_featured} onChange={(value) => set("is_featured", value)} />
      <fieldset>
        <legend>Search engine text (optional)</legend>
        <TextField label="SEO title" value={form.seo_title} maxLength={160} error={errors.seo_title} onChange={(value) => set("seo_title", value)} />
        <TextField label="SEO description" multiline rows={3} value={form.seo_description} maxLength={320} error={errors.seo_description} onChange={(value) => set("seo_description", value)} />
      </fieldset>
      <NoticeBar notice={notice} />
      <div className="admin-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save category"}
        </button>
        <LinkButton href="/admin/categories" secondary>
          Back to list
        </LinkButton>
        {initial && <DeleteButton busy={busy} onConfirm={remove} />}
      </div>
    </form>
  );
}

export function CategoryEditor() {
  const id = useSearchParams().get("id");
  const valid = id !== null && /^\d+$/.test(id);
  const record = useRecord<AdminCategory>(valid ? `/admin/categories/${id}` : null);

  if (id !== null && !valid) return <p className="admin-error">Invalid category.</p>;
  return (
    <>
      <PageHeader title={id ? "Edit category" : "New category"} />
      {id ? (
        record.error ? (
          <div className="admin-card">
            <p className="admin-error" role="alert">
              {record.error}
            </p>
          </div>
        ) : record.data ? (
          <CategoryForm key={record.data.updated_at} initial={record.data} />
        ) : (
          <p className="admin-muted" role="status">
            Loading…
          </p>
        )
      ) : (
        <CategoryForm initial={null} />
      )}
    </>
  );
}
