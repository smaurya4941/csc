import { Suspense } from "react";
import { FaqEditor } from "@/components/admin/FaqsModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <FaqEditor />
    </Suspense>
  );
}
