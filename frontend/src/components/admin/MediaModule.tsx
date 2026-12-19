"use client";

import { useRef, useState } from "react";
import { adminRequest } from "@/lib/admin/api";
import type { MediaItem } from "@/lib/admin/types";
import {
  DeleteButton,
  ListShell,
  NoticeBar,
  PageHeader,
  Pager,
  TextField,
  formatDate,
  useList,
  useSubmit,
} from "./kit";

const MAX_BYTES = 2 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];

function kb(bytes: number) {
  return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/** Client-side pre-check for a friendlier message; the server re-validates everything. */
function precheck(file: File): string {
  if (!TYPES.includes(file.type)) return "Choose a JPEG, PNG or WebP image.";
  if (file.size > MAX_BYTES) return "The image must be 2 MB or smaller.";
  return "";
}

function UploadForm({ onUploaded }: { onUploaded: (item: MediaItem) => void }) {
  const { busy, errors, notice, run, setNotice } = useSubmit();
  const [alt, setAlt] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const input = useRef<HTMLInputElement>(null);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    if (!file) {
      setNotice({ ok: false, text: "Choose an image first." });
      return;
    }
    const problem = precheck(file);
    if (problem) {
      setNotice({ ok: false, text: problem });
      return;
    }
    const body = new FormData();
    body.append("file", file);
    body.append("alt_text", alt);
    const result = await run(
      () => adminRequest<{ data: MediaItem }>("POST", "/admin/media", body),
      "Image uploaded.",
    );
    if (result) {
      setAlt("");
      setFile(null);
      if (input.current) input.current.value = "";
      onUploaded(result.data);
    }
  }

  return (
    <form className="admin-card admin-form admin-wide" onSubmit={submit} noValidate>
      <h2>Upload an image</h2>
      <p className="admin-muted">
        JPEG, PNG or WebP, up to 2 MB and 4096 × 4096 px. Site images only (logo,
        category and blog images). Never upload customer documents.
      </p>
      <div className="admin-field">
        <label htmlFor="media-file">Image file</label>
        <input
          id="media-file"
          ref={input}
          type="file"
          accept="image/jpeg,image/png,image/webp"
          onChange={(event) => setFile(event.target.files?.[0] ?? null)}
          aria-invalid={Boolean(errors.file)}
        />
        {errors.file && <span className="admin-field-error">{errors.file}</span>}
      </div>
      <TextField
        label="Description (alt text)"
        value={alt}
        onChange={setAlt}
        maxLength={200}
        required
        error={errors.alt_text}
        hint="Describe the image for people who cannot see it."
      />
      <NoticeBar notice={notice} />
      <button className="admin-button" type="submit" disabled={busy}>
        {busy ? "Uploading…" : "Upload"}
      </button>
    </form>
  );
}

function MediaRow({ item, onChanged }: { item: MediaItem; onChanged: () => void }) {
  const { busy, notice, errors, run } = useSubmit();
  const [alt, setAlt] = useState(item.alt_text);

  return (
    <tr>
      <td>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={item.url} alt={item.alt_text} width={64} height={48} className="admin-thumb" />
      </td>
      <td>
        <TextField label="Alt text" value={alt} onChange={setAlt} maxLength={200} error={errors.alt_text} />
        <button
          className="admin-button admin-button-secondary"
          disabled={busy || alt === item.alt_text}
          onClick={async () => {
            if (await run(() => adminRequest("PATCH", `/admin/media/${item.id}`, { alt_text: alt }), "Saved.")) onChanged();
          }}
        >
          Save text
        </button>
        <NoticeBar notice={notice} />
      </td>
      <td>
        {item.width}×{item.height}
        <br />
        {kb(item.size_bytes)}
      </td>
      <td>{formatDate(item.created_at)}</td>
      <td>
        <DeleteButton
          busy={busy}
          onConfirm={async () => {
            const done = await run(async () => {
              await adminRequest("DELETE", `/admin/media/${item.id}`);
              return true;
            });
            if (done) onChanged();
          }}
        />
      </td>
    </tr>
  );
}

export function MediaLibrary() {
  const [q, setQ] = useState("");
  const [page, setPage] = useState(1);
  const list = useList<MediaItem>("/admin/media", { q: q.trim() || undefined, page, per_page: 12 });

  return (
    <>
      <PageHeader title="Media library" />
      <UploadForm onUploaded={() => (page === 1 ? list.reload() : setPage(1))} />
      <div className="admin-toolbar">
        <input
          type="search"
          placeholder="Search by description"
          aria-label="Search images"
          value={q}
          maxLength={100}
          onChange={(event) => {
            setQ(event.target.value);
            setPage(1);
          }}
        />
      </div>
      <ListShell {...list} empty={list.rows.length === 0} onRetry={list.reload}>
        <table className="admin-table">
          <thead>
            <tr>
              <th>Preview</th>
              <th>Description</th>
              <th>Size</th>
              <th>Uploaded</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {list.rows.map((item) => (
              <MediaRow key={`${item.id}-${item.updated_at}`} item={item} onChanged={list.reload} />
            ))}
          </tbody>
        </table>
      </ListShell>
      <Pager meta={list.meta} onPage={setPage} />
      <p className="admin-muted">
        An image that is still used by a category, article or the site settings cannot be
        deleted. Replace it there first.
      </p>
    </>
  );
}

/** Pick (or upload) an image for a form field. Value is a media id or null. */
export function ImageField({
  label,
  value,
  onChange,
  error,
  pngOnly,
}: {
  label: string;
  value: number | null;
  onChange: (id: number | null) => void;
  error?: string;
  pngOnly?: boolean;
}) {
  const list = useList<MediaItem>("/admin/media", { per_page: 50 });
  const { busy, notice, run, setNotice } = useSubmit();
  const [extra, setExtra] = useState<MediaItem[]>([]);
  const [alt, setAlt] = useState("");

  const options = [...extra, ...list.rows.filter((row) => !extra.some((item) => item.id === row.id))].filter(
    (item) => !pngOnly || item.mime_type === "image/png",
  );
  const current = options.find((item) => item.id === value) ?? null;

  async function upload(file: File | undefined) {
    if (!file) return;
    const problem = precheck(file) || (pngOnly && file.type !== "image/png" ? "Choose a PNG image." : "");
    if (problem) return setNotice({ ok: false, text: problem });
    if (!alt.trim()) return setNotice({ ok: false, text: "Add a description for the image first." });
    const body = new FormData();
    body.append("file", file);
    body.append("alt_text", alt.trim());
    const result = await run(() => adminRequest<{ data: MediaItem }>("POST", "/admin/media", body), "Uploaded and selected.");
    if (result) {
      setExtra((items) => [result.data, ...items]);
      onChange(result.data.id);
      setAlt("");
    }
  }

  return (
    <fieldset className="admin-image-field">
      <legend>{label}</legend>
      {current && (
        // eslint-disable-next-line @next/next/no-img-element
        <img src={current.url} alt={current.alt_text} className="admin-thumb-large" />
      )}
      {value !== null && !current && <p className="admin-muted">Image #{value} selected.</p>}
      <div className="admin-field">
        <label htmlFor={`img-${label}`}>Choose from library</label>
        <select
          id={`img-${label}`}
          value={value === null ? "" : String(value)}
          onChange={(event) => onChange(event.target.value ? Number(event.target.value) : null)}
        >
          <option value="">No image</option>
          {options.map((item) => (
            <option key={item.id} value={item.id}>
              {item.alt_text || `Image ${item.id}`} ({item.width}×{item.height})
            </option>
          ))}
        </select>
      </div>
      <div className="admin-field">
        <label htmlFor={`img-alt-${label}`}>Or upload new — description</label>
        <input id={`img-alt-${label}`} value={alt} maxLength={200} onChange={(event) => setAlt(event.target.value)} />
        <input
          type="file"
          aria-label={`Upload ${label}`}
          accept={pngOnly ? "image/png" : "image/jpeg,image/png,image/webp"}
          disabled={busy}
          onChange={(event) => {
            void upload(event.target.files?.[0]);
            event.target.value = "";
          }}
        />
      </div>
      <NoticeBar notice={notice} />
      {error && <span className="admin-field-error">{error}</span>}
    </fieldset>
  );
}
