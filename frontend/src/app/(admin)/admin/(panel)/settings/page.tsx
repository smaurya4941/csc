import { Suspense } from "react";
import { SettingsEditor } from "@/components/admin/SettingsModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <SettingsEditor />
    </Suspense>
  );
}
