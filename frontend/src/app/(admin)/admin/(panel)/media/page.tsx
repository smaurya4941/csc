import { Suspense } from "react";
import { MediaLibrary } from "@/components/admin/MediaModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <MediaLibrary />
    </Suspense>
  );
}
