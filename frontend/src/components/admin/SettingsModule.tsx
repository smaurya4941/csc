"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { AdminLegalPage, SettingsData } from "@/lib/admin/types";
import { ImageField } from "./MediaModule";
import {
  CheckField,
  LinkButton,
  ListEditor,
  ListShell,
  NoticeBar,
  PageHeader,
  TextField,
  formatDate,
  useList,
  useRecord,
  useSubmit,
  useUnsavedGuard,
} from "./kit";

// ---- Website settings ---------------------------------------------------

const PAGES = ["home", "services", "about", "contact", "blog", "faqs"] as const;
type Str = { v: string };

type Form = Omit<
  SettingsData,
  "phones" | "hero_trust_items" | "credentials" | "effective_allow_indexing" | "page_seo"
> & {
  phones: Str[];
  hero_trust_items: Str[];
  credentials: Str[];
  page_seo: Record<string, { title: string; description: string }>;
};

const strs = (values: string[]): Str[] => values.map((v) => ({ v }));
/** Blank rows are dropped rather than sent as empty values. */
const filled = (items: Str[]) => items.map((item) => item.v.trim()).filter((value) => value !== "");

function toForm(data: SettingsData): Form {
  return {
    ...data,
    phones: strs(data.phones),
    hero_trust_items: strs(data.hero_trust_items),
    credentials: strs(data.credentials),
    page_seo: Object.fromEntries(
      PAGES.map((page) => [
        page,
        { title: data.page_seo[page]?.title ?? "", description: data.page_seo[page]?.description ?? "" },
      ]),
    ),
  };
}

function SettingsForm({ initial }: { initial: SettingsData }) {
  const { busy, errors, notice, run } = useSubmit();
  const [form, setForm] = useState<Form>(() => toForm(initial));
  const [dirty, setDirty] = useState(false);
  useUnsavedGuard(dirty);

  const set = <K extends keyof Form>(key: K, value: Form[K]) => {
    setDirty(true);
    setForm((current) => ({ ...current, [key]: value }));
  };
  const text = (key: keyof Form, label: string, extra: { multiline?: boolean; rows?: number; max?: number; hint?: string; type?: "text" | "email" | "url" | "tel" } = {}) => (
    <TextField
      label={label}
      value={String((form[key] as string | null) ?? "")}
      multiline={extra.multiline}
      rows={extra.rows}
      maxLength={extra.max}
      hint={extra.hint}
      type={extra.type}
      error={errors[key]}
      onChange={(value) => set(key, value as never)}
    />
  );
  const strList = (key: "phones" | "hero_trust_items" | "credentials", title: string, max: number, add: string, itemLabel: string, itemMax: number) => (
    <ListEditor
      title={title}
      items={form[key]}
      max={max}
      addLabel={add}
      makeItem={() => ({ v: "" })}
      onChange={(items) => set(key, items)}
      error={errors[key]}
      renderItem={(item, index, update) => (
        <TextField label={`${itemLabel} ${index + 1}`} value={item.v} maxLength={itemMax} error={errors[`${key}.${index}`]} onChange={(value) => update({ v: value })} />
      )}
    />
  );

  async function save(event: React.FormEvent) {
    event.preventDefault();
    const nullable = (value: string | null) => (value && value.trim() ? value : null);
    const payload = {
      site_name: form.site_name,
      tagline: form.tagline,
      logo_id: form.logo_id,
      favicon_id: form.favicon_id,
      default_share_image_id: form.default_share_image_id,
      is_demo: form.is_demo,
      phones: filled(form.phones),
      whatsapp_number: nullable(form.whatsapp_number),
      email: nullable(form.email),
      address: nullable(form.address),
      working_hours: nullable(form.working_hours),
      map_url: nullable(form.map_url),
      social_links: form.social_links,
      hero_headline: form.hero_headline,
      hero_description: form.hero_description,
      hero_trust_items: filled(form.hero_trust_items),
      home_steps: form.home_steps,
      statistics: form.statistics,
      testimonials: form.testimonials.map((t) => ({ ...t, rating: Number(t.rating) || 5 })),
      about_story: form.about_story,
      about_mission: form.about_mission,
      about_values: form.about_values,
      team: form.team,
      credentials: filled(form.credentials),
      footer_text: form.footer_text,
      disclaimer_text: form.disclaimer_text,
      default_title_template: form.default_title_template,
      default_meta_description: form.default_meta_description,
      page_seo: Object.fromEntries(
        PAGES.map((page) => [page, { title: nullable(form.page_seo[page].title), description: nullable(form.page_seo[page].description) }]),
      ),
      allow_indexing: form.allow_indexing,
      sitemap_enabled: form.sitemap_enabled,
    };
    const result = await run(
      () => adminRequest<{ data: SettingsData }>("PATCH", "/admin/settings", payload),
      "Settings saved. The public website picks up changes within a minute or two.",
    );
    if (result) {
      setDirty(false);
      setForm(toForm(result.data));
    }
  }

  return (
    <form className="admin-form admin-wide" onSubmit={save} noValidate>
      <section className="admin-card">
        <h2>Branding</h2>
        {text("site_name", "Website name", { max: 120 })}
        {text("tagline", "Tagline", { max: 255 })}
        <ImageField label="Logo" value={form.logo_id} error={errors.logo_id} onChange={(id) => set("logo_id", id)} />
        <ImageField label="Favicon (PNG only)" pngOnly value={form.favicon_id} error={errors.favicon_id} onChange={(id) => set("favicon_id", id)} />
        <ImageField label="Default share image" value={form.default_share_image_id} error={errors.default_share_image_id} onChange={(id) => set("default_share_image_id", id)} />
        <CheckField label="Demo mode" hint="While on, contact links stay inactive and search engines are told not to index the site." checked={form.is_demo} onChange={(value) => set("is_demo", value)} />
      </section>

      <section className="admin-card">
        <h2>Contact information</h2>
        {strList("phones", "Phone numbers", 3, "Add phone number", "Phone", 16)}
        <p className="admin-muted">Use international format, for example +919876543210.</p>
        {text("whatsapp_number", "WhatsApp number", { max: 16, type: "tel" })}
        {text("email", "Email address", { max: 254, type: "email" })}
        {text("address", "Address", { multiline: true, rows: 3, max: 1000 })}
        {text("working_hours", "Working hours", { max: 255 })}
        {text("map_url", "Map link (https)", { max: 2048, type: "url" })}
        <ListEditor
          title="Social links"
          items={form.social_links}
          max={8}
          addLabel="Add link"
          makeItem={() => ({ label: "", url: "" })}
          onChange={(items) => set("social_links", items)}
          error={errors.social_links}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Label" value={item.label} maxLength={120} error={errors[`social_links.${index}.label`]} onChange={(value) => update({ label: value })} />
              <TextField label="Address (https)" type="url" value={item.url} maxLength={2048} error={errors[`social_links.${index}.url`]} onChange={(value) => update({ url: value })} />
            </>
          )}
        />
      </section>

      <section className="admin-card">
        <h2>Home page</h2>
        {text("hero_headline", "Headline", { max: 200 })}
        {text("hero_description", "Description", { multiline: true, rows: 3, max: 600 })}
        {strList("hero_trust_items", "Trust points", 3, "Add trust point", "Point", 120)}
        <ListEditor
          title="How it works (steps)"
          items={form.home_steps}
          max={4}
          addLabel="Add step"
          makeItem={() => ({ title: "", description: "" })}
          onChange={(items) => set("home_steps", items)}
          error={errors.home_steps}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Title" value={item.title} maxLength={120} error={errors[`home_steps.${index}.title`]} onChange={(value) => update({ title: value })} />
              <TextField label="Description" multiline rows={2} value={item.description} maxLength={600} error={errors[`home_steps.${index}.description`]} onChange={(value) => update({ description: value })} />
            </>
          )}
        />
        <ListEditor
          title="Statistics"
          items={form.statistics}
          max={4}
          addLabel="Add statistic"
          makeItem={() => ({ value: "", label: "" })}
          onChange={(items) => set("statistics", items)}
          error={errors.statistics}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Value (e.g. 500+)" value={item.value} maxLength={40} error={errors[`statistics.${index}.value`]} onChange={(value) => update({ value })} />
              <TextField label="Label" value={item.label} maxLength={120} error={errors[`statistics.${index}.label`]} onChange={(value) => update({ label: value })} />
            </>
          )}
        />
        <ListEditor
          title="Testimonials"
          items={form.testimonials}
          max={6}
          addLabel="Add testimonial"
          makeItem={() => ({ quote: "", display_name: "", role: "", rating: 5 })}
          onChange={(items) => set("testimonials", items)}
          error={errors.testimonials}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Quote" multiline rows={2} value={item.quote} maxLength={600} error={errors[`testimonials.${index}.quote`]} onChange={(value) => update({ quote: value })} />
              <TextField label="Display name" value={item.display_name} maxLength={120} error={errors[`testimonials.${index}.display_name`]} onChange={(value) => update({ display_name: value })} />
              <TextField label="Role" value={item.role} maxLength={120} error={errors[`testimonials.${index}.role`]} onChange={(value) => update({ role: value })} />
              <TextField label="Rating (1–5)" type="number" value={String(item.rating)} error={errors[`testimonials.${index}.rating`]} onChange={(value) => update({ rating: Number(value) })} />
            </>
          )}
        />
      </section>

      <section className="admin-card">
        <h2>About page</h2>
        {text("about_story", "Our story", { multiline: true, rows: 6, max: 20000 })}
        {text("about_mission", "Our mission", { multiline: true, rows: 4, max: 20000 })}
        <ListEditor
          title="Values"
          items={form.about_values}
          max={8}
          addLabel="Add value"
          makeItem={() => ({ title: "", description: "" })}
          onChange={(items) => set("about_values", items)}
          error={errors.about_values}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Title" value={item.title} maxLength={120} error={errors[`about_values.${index}.title`]} onChange={(value) => update({ title: value })} />
              <TextField label="Description" multiline rows={2} value={item.description} maxLength={600} error={errors[`about_values.${index}.description`]} onChange={(value) => update({ description: value })} />
            </>
          )}
        />
        <ListEditor
          title="Team"
          items={form.team}
          max={12}
          addLabel="Add team member"
          makeItem={() => ({ display_name: "", role: "", description: "" })}
          onChange={(items) => set("team", items)}
          error={errors.team}
          renderItem={(item, index, update) => (
            <>
              <TextField label="Name" value={item.display_name} maxLength={120} error={errors[`team.${index}.display_name`]} onChange={(value) => update({ display_name: value })} />
              <TextField label="Role" value={item.role} maxLength={120} error={errors[`team.${index}.role`]} onChange={(value) => update({ role: value })} />
              <TextField label="Description" multiline rows={2} value={item.description} maxLength={600} error={errors[`team.${index}.description`]} onChange={(value) => update({ description: value })} />
            </>
          )}
        />
        {strList("credentials", "Credentials", 12, "Add credential", "Credential", 255)}
      </section>

      <section className="admin-card">
        <h2>Footer and search engines</h2>
        {text("footer_text", "Footer text", { max: 500 })}
        {text("disclaimer_text", "Short disclaimer", { max: 500 })}
        {text("default_title_template", "Page title template", { max: 200, hint: "Must contain {title}, e.g. {title} | Prachaar" })}
        {text("default_meta_description", "Default meta description", { multiline: true, rows: 3, max: 320 })}
        {PAGES.map((page) => (
          <fieldset key={page}>
            <legend>{page[0].toUpperCase() + page.slice(1)} page SEO</legend>
            <TextField label="Title" value={form.page_seo[page].title} maxLength={160} error={errors[`page_seo.${page}.title`]} onChange={(value) => set("page_seo", { ...form.page_seo, [page]: { ...form.page_seo[page], title: value } })} />
            <TextField label="Description" multiline rows={2} value={form.page_seo[page].description} maxLength={320} error={errors[`page_seo.${page}.description`]} onChange={(value) => set("page_seo", { ...form.page_seo, [page]: { ...form.page_seo[page], description: value } })} />
          </fieldset>
        ))}
        <CheckField label="Allow search engines to index the site" hint={initial.effective_allow_indexing ? "(currently effective)" : "(has no effect while demo mode is on or outside production)"} checked={form.allow_indexing} onChange={(value) => set("allow_indexing", value)} />
        <CheckField label="Publish the sitemap" checked={form.sitemap_enabled} onChange={(value) => set("sitemap_enabled", value)} />
      </section>

      <NoticeBar notice={notice} />
      <div className="admin-actions admin-sticky-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save settings"}
        </button>
      </div>
    </form>
  );
}

export function SettingsEditor() {
  const record = useRecord<SettingsData>("/admin/settings");
  return (
    <>
      <PageHeader title="Website settings" />
      {record.error ? (
        <div className="admin-card">
          <p className="admin-error" role="alert">
            {record.error}
          </p>
          <button className="admin-button" onClick={record.reload}>
            Try again
          </button>
        </div>
      ) : record.data ? (
        <SettingsForm initial={record.data} />
      ) : (
        <p className="admin-muted" role="status">
          Loading…
        </p>
      )}
    </>
  );
}

// ---- Legal pages --------------------------------------------------------

export function LegalList() {
  const list = useList<AdminLegalPage>("/admin/legal-pages", { per_page: 10 });
  return (
    <>
      <PageHeader title="Legal pages" />
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Page</th>
              <th>Address</th>
              <th>Version</th>
              <th>Last updated</th>
            </tr>
          </thead>
          <tbody>
            {list.rows.map((page) => (
              <tr key={page.slug}>
                <td>
                  <Link href={`/admin/legal/edit?slug=${page.slug}`}>{page.title}</Link>
                </td>
                <td>{page.path}</td>
                <td>{page.version}</td>
                <td>{formatDate(page.updated_at)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </ListShell>
    </>
  );
}

function LegalForm({ initial }: { initial: AdminLegalPage }) {
  const { busy, errors, notice, run } = useSubmit();
  const [page, setPage] = useState(initial);
  const [form, setForm] = useState({
    title: initial.title,
    content: initial.content,
    seo_title: initial.seo_title ?? "",
    seo_description: initial.seo_description ?? "",
  });
  const [dirty, setDirty] = useState(false);
  useUnsavedGuard(dirty);
  const set = (key: keyof typeof form, value: string) => {
    setDirty(true);
    setForm((current) => ({ ...current, [key]: value }));
  };

  async function save(event: React.FormEvent) {
    event.preventDefault();
    const result = await run(
      () =>
        adminRequest<{ data: AdminLegalPage }>("PATCH", `/admin/legal-pages/${initial.slug}`, {
          title: form.title,
          content: form.content,
          seo_title: form.seo_title || null,
          seo_description: form.seo_description || null,
        }),
      "Page saved.",
    );
    if (result) {
      setDirty(false);
      setPage(result.data);
    }
  }

  const policy = initial.slug === "privacy-policy";
  return (
    <form className="admin-card admin-form admin-wide" onSubmit={save} noValidate>
      <p className="admin-muted">
        Version {page.version} · last updated {formatDate(page.updated_at)}.
        {policy && " Changing the policy text raises the version, so visitors consent to the new text on their next inquiry."}
      </p>
      <TextField label="Title" value={form.title} required maxLength={160} error={errors.title} onChange={(value) => set("title", value)} />
      <TextField label="Content" value={form.content} required multiline rows={18} maxLength={100000} error={errors.content} hint="Plain text. Leave a blank line between paragraphs." onChange={(value) => set("content", value)} />
      <fieldset>
        <legend>Search engine text (optional)</legend>
        <TextField label="SEO title" value={form.seo_title} maxLength={160} error={errors.seo_title} onChange={(value) => set("seo_title", value)} />
        <TextField label="SEO description" multiline rows={3} value={form.seo_description} maxLength={320} error={errors.seo_description} onChange={(value) => set("seo_description", value)} />
      </fieldset>
      <NoticeBar notice={notice} />
      <div className="admin-actions">
        <button className="admin-button" type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save page"}
        </button>
        <LinkButton href="/admin/legal" secondary>
          Back to list
        </LinkButton>
      </div>
    </form>
  );
}

export function LegalEditor() {
  const slug = useSearchParams().get("slug");
  const valid = slug !== null && /^[a-z0-9-]{1,120}$/.test(slug);
  const record = useRecord<AdminLegalPage>(valid ? `/admin/legal-pages/${slug}` : null);
  return (
    <>
      <PageHeader title="Edit legal page" />
      {!valid ? (
        <p className="admin-error">Invalid page.</p>
      ) : record.error ? (
        <div className="admin-card">
          <p className="admin-error" role="alert">
            {record.error}
          </p>
        </div>
      ) : record.data ? (
        <LegalForm initial={record.data} />
      ) : (
        <p className="admin-muted" role="status">
          Loading…
        </p>
      )}
    </>
  );
}
