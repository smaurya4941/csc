import type { Metadata } from "next";
import type { ReactNode } from "react";
import { AdminSessionProvider } from "@/components/admin/AdminSession";

// The admin area is never indexed, regardless of public site settings.
export const metadata: Metadata = {
  title: "Prachaar Admin",
  robots: { index: false, follow: false },
};

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <AdminSessionProvider>
      <div className="admin-root">{children}</div>
    </AdminSessionProvider>
  );
}
