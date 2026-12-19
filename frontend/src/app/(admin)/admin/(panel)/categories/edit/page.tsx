import { Suspense } from "react";
import { CategoryEditor } from "@/components/admin/CategoriesModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <CategoryEditor />
    </Suspense>
  );
}
