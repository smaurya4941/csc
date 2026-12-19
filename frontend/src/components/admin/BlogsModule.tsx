"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { AdminBlog, AdminService, RelatedServiceItem } from "@/lib/admin/types";
import { ImageField } from "./MediaModule";
import {
  DeleteButton,
  LinkButton,
  ListShell,
  NoticeBar,
  PageHeader,
  Pager,
  SelectField,
  StatusPill,
  TextField,
  formatDate,
  slugify,
  useList,
  useRecord,
  useSubmit,
  useUnsavedGuard,
} from "./kit";

export function BlogList() {
  const [q, setQ] = useState("");
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const list = useList<AdminBlog>("/admin/blogs", {
    q: q.trim() || undefined,
    status: status || undefined,
    page,
    per_page: 20,
  });

  return (
    <>
      <PageHeader title="Blog posts">
        <LinkButton href="/admin/blogs/new">New post</LinkButton>
      </PageHeader>
      <div className="admin-toolbar">
        <input
          type="search"
          placeholder="Search titles"
          aria-label="Search titles"
          value={q}
          maxLength={100}
          onChange={(event) => {
            setQ(event.target.value);
            setPage(1);
          }}
        />
        <select
          aria-label="Filter by status"
          value={status}
          onChange={(event) => {
            setStatus(event.target.value);
            setPage(1);
          }}
        >
          <option value="">All posts</option>
          <option value="draft">Drafts</option>
          <option value="published">Published</option>
        </select>
      </div>
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Author</th>
              <th>Published</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((post) => (
              <tr key={post.id}>
                <td>
                  <Link href={`/admin/blogs/edit?id=${post.id}`}>{post.title}</Link>
                </td>
                <td>{post.author_name}</td>
                <td>{formatDate(post.published_at)}</td>
                <td>
                  <StatusPill on={post.is_public} onLabel="Live" offLabel={post.status === "published" ? "Scheduled" : "Draft"} />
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
  title: string;
  slug: string;
  excerpt: string;
  content: string;
  author_name: string;
  featured_image_id: number | null;
  status: "draft" | "published";
  published_at: string;
  seo_title: string;
  seo_description: string;
  related_services: RelatedServiceItem[];
};

/** ISO timestamp → value for <input type="datetime-local"> in the browser's zone. */
function toLocalInput(iso: string | null): string {
  if (!iso) return "";
  const date = new Date(iso);
  const pad = (n: number) => String(n).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function toForm(post: AdminBlog | null): Form {
  return {
    title: post?.title ?? "",
    slug: post?.slug ?? "",
    excerpt: post?.excerpt ?? "",
    content: post?.content ?? "",
    author_name: post?.author_name ?? "Prachaar",
    featured_image_id: post?.featured_image_id ?? null,
    status: post?.status ?? "draft",
    published_at: toLocalInput(post?.published_at ?? null),
    seo_title: post?.seo_title ?? "",
    seo_description: post?.seo_description ?? "",
    related_services: post?.related_services ?? [],
  };
}

function BlogForm({ initial }: { initial: AdminBlog | null }) {
  const router = useRouter();
  const { busy, errors, notice, run } = useSubmit();
  const services = useList<AdminService>("/admin/services", { per_page: 50 });
  const [form, setForm] = useState<Form>(() => toForm(initial));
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
      title: form.title,
      slug: form.slug,
      excerpt: form.excerpt,
      content: form.content,
      author_name: form.author_name,
      featured_image_id: form.featured_image_id,
      status: form.status,
      published_at: form.published_at ? new Date(form.published_at).toISOString() : null,
      seo_title: form.seo_title || null,
      seo_description: form.seo_description || null,
      related_services: form.related_services.map((related, index) => ({
        service_id: related.service_id,
        sort_order: index,
      })),
    };
    const result = await run(
      () =>
        initial
          ? adminRequest<{ data: AdminBlog }>("PATCH", `/admin/blogs/${initial.id}`, payload)
          : adminRequest<{ data: AdminBlog }>("POST", "/admin/blogs", payload),
      form.status === "published" ? "Post saved and published." : "Draft saved.",
    );
    if (result) {
      setDirty(false);
      if (initial) setForm(toForm(result.data));
      else router.replace(`/admin/blogs/edit?id=${result.data.id}`);
    }
  }

  async function remove() {
    if (!initial) return;
    const done = await run(async () => {
      await adminRequest("DELETE", `/admin/blogs/${initial.id}`);
      return true;
    });
    if (done) router.replace("/admin/blogs");
  }

  const relatable = services.rows.filter((row) => !form.related_services.some((r) => r.service_id === row.id));

  return (
    <form className="admin-card admin-form admin-wide" onSubmit={save} noValidate>
      <TextField
        label="Title"
        value={form.title}
        required
        maxLength={200}
        error={errors.title}
        onChange={(value) => {
          set("title", value);
          if (!slugTouched) set("slug", slugify(value));
        }}
      />
      <TextField
        label="URL slug"
        value={form.slug}
        required
        maxLength={120}
        error={errors.slug}
        hint="Changing it keeps the old address working through a redirect."
        onChange={(value) => {
          setSlugTouched(true);
          set("slug", value);
        }}
      />
      <TextField label="Summary" value={form.excerpt} required multiline rows={3} maxLength={600} error={errors.excerpt} onChange={(value) => set("excerpt", value)} />
      <TextField
        label="Article text"
        value={form.content}
        required
        multiline
        rows={16}
        maxLength={100000}
        error={errors.content}
        hint="Plain text. Leave a blank line between paragraphs. HTML is not allowed."
        onChange={(value) => set("content", value)}
      />
      <TextField label="Author name" value={form.author_name} required maxLength={120} error={errors.author_name} onChange={(value) => set("author_name", value)} />
      <ImageField label="Featured image" value={form.featured_image_id} error={errors.featured_image_id} onChange={(id) => set("featured_image_id", id)} />

      <fieldset>
        <legend>Publishing</legend>
        <SelectField
          label="Status"
          value={form.status}
          error={errors.status}
          options={[
            { value: "draft", label: "Draft (hidden)" },
            { value: "published", label: "Published" },
          ]}
          onChange={(value) => set("status", value as Form["status"])}
        />
        <TextField
          label="Publish date and time"
          type="datetime-local"
          value={form.published_at}
          error={errors.published_at}
          hint="Leave empty to publish now. Dates in the future are not allowed."
          onChange={(value) => set("published_at", value)}
        />
      </fieldset>

      <fieldset className="admin-list-editor">
        <legend>Related services</legend>
        {form.related_services.length === 0 && <p className="admin-muted">None yet.</p>}
        {form.related_services.map((related, index) => (
          <div className="admin-list-row" key={related.service_id}>
            <div className="admin-list-fields">
              {related.name ?? services.rows.find((row) => row.id === related.service_id)?.name ?? `Service #${related.service_id}`}
              {related.is_public === false && <span className="admin-muted"> (not public)</span>}
            </div>
            <div className="admin-list-tools">
              <button type="button" className="admin-icon-button" aria-label={`Remove related service ${index + 1}`} onClick={() => set("related_services", form.related_services.filter((_, i) => i !== index))}>
                ✕
              </button>
            </div>
          </div>
        ))}
        <SelectField
          label="Add a related service"
          value=""
          emptyLabel="Choose…"
          options={relatable.map((row) => ({ value: String(row.id), label: row.name }))}
          disabled={form.related_services.length >= 20}
          onChange={(value) => {
            const row = services.rows.find((r) => String(r.id) === value);
            if (row) set("related_services", [...form.related_services, { service_id: row.id, name: row.name, sort_order: form.related_services.length }]);
          }}
        />
      </fieldset>

      <fieldset>
        <legend>Search engine text (optional)</legend>
        <TextField label="SEO title" value={form.seo_title} maxLength={160} error={errors.seo_title} onChange={(value) => set("seo_title", value)} />
        <TextField label="SEO description" multiline rows={3} value={form.seo_description} maxLength={320} error={errors.seo_description} onChange={(value) => set("seo_description", value)} />
      </fieldset>

      <NoticeBar notice={notice} />
      <div className="admin-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : form.status === "published" ? "Save and publish" : "Save draft"}
        </button>
        <LinkButton href="/admin/blogs" secondary>
          Back to list
        </LinkButton>
        {initial && <DeleteButton busy={busy} onConfirm={remove} />}
      </div>
    </form>
  );
}

export function BlogEditor() {
  const id = useSearchParams().get("id");
  const valid = id !== null && /^\d+$/.test(id);
  const record = useRecord<AdminBlog>(valid ? `/admin/blogs/${id}` : null);

  if (id !== null && !valid) return <p className="admin-error">Invalid post.</p>;
  return (
    <>
      <PageHeader title={id ? "Edit post" : "New post"} />
      {id ? (
        record.error ? (
          <div className="admin-card">
            <p className="admin-error" role="alert">
              {record.error}
            </p>
          </div>
        ) : record.data ? (
          <BlogForm initial={record.data} />
        ) : (
          <p className="admin-muted" role="status">
            Loading…
          </p>
        )
      ) : (
        <BlogForm initial={null} />
      )}
    </>
  );
}
