import { Suspense } from "react";
import { InquiryList } from "@/components/admin/InquiriesModule";

// useSearchParams needs a Suspense boundary.
export default function Page() {
  return (
    <Suspense fallback={<p className="admin-muted">Loading…</p>}>
      <InquiryList />
    </Suspense>
  );
}
