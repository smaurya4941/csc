import { Suspense } from "react";
import { LegalEditor } from "@/components/admin/SettingsModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <LegalEditor />
    </Suspense>
  );
}
