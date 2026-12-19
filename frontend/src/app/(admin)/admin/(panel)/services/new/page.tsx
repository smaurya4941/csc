import { Suspense } from "react";
import { ServiceEditor } from "@/components/admin/ServicesModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <ServiceEditor />
    </Suspense>
  );
}
