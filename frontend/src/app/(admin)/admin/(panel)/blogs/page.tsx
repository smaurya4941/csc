import { Suspense } from "react";
import { BlogList } from "@/components/admin/BlogsModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <BlogList />
    </Suspense>
  );
}
