import { Suspense } from "react";
import { FaqList } from "@/components/admin/FaqsModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <FaqList />
    </Suspense>
  );
}
