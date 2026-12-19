"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useState, type ReactNode } from "react";
import { useRequireAdmin } from "./AdminSession";

const NAV: { href: string; label: string }[] = [
  { href: "/admin", label: "Dashboard" },
  { href: "/admin/inquiries", label: "Inquiries" },
  { href: "/admin/categories", label: "Categories" },
  { href: "/admin/services", label: "Services" },
  { href: "/admin/faqs", label: "FAQs" },
  { href: "/admin/blogs", label: "Blog posts" },
  { href: "/admin/legal", label: "Legal pages" },
  { href: "/admin/media", label: "Media" },
  { href: "/admin/settings", label: "Settings" },
  { href: "/admin/account", label: "Account" },
];

function isCurrent(pathname: string, href: string) {
  return href === "/admin" ? pathname === href : pathname === href || pathname.startsWith(`${href}/`);
}

export function AdminShell({ children }: { children: ReactNode }) {
  const session = useRequireAdmin();
  const pathname = usePathname();
  const router = useRouter();
  const [signingOut, setSigningOut] = useState(false);
  const [logoutError, setLogoutError] = useState("");

  if (session.state.status === "loading") {
    return (
      <div className="admin-center" role="status">
        Checking your session…
      </div>
    );
  }
  if (session.state.status === "unavailable") {
    return (
      <div className="admin-center">
        <div className="admin-card">
          <h1>Can’t reach the server</h1>
          <p className="admin-muted">
            The admin service is unavailable right now. Nothing has been lost.
          </p>
          <button className="admin-button" onClick={() => void session.refresh()}>
            Try again
          </button>
        </div>
      </div>
    );
  }
  if (session.state.status !== "authenticated") {
    // Redirecting to the login page.
    return (
      <div className="admin-center" role="status">
        Redirecting to sign in…
      </div>
    );
  }

  const { user } = session.state;

  async function signOut() {
    setSigningOut(true);
    setLogoutError("");
    try {
      await session.logout();
      router.replace("/admin/login");
    } catch {
      setLogoutError("Could not sign out. Check your connection and try again.");
      setSigningOut(false);
    }
  }

  return (
    <div className="admin-layout">
      <aside className="admin-sidebar" aria-label="Admin navigation">
        <Link href="/admin" className="admin-brand">
          Prachaar <span>Admin</span>
        </Link>
        <nav>
          {NAV.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              aria-current={isCurrent(pathname, item.href) ? "page" : undefined}
            >
              {item.label}
            </Link>
          ))}
        </nav>
      </aside>
      <div className="admin-main">
        <header className="admin-topbar">
          <span className="admin-user">
            Signed in as <strong>{user.name}</strong>
          </span>
          <div>
            {logoutError && (
              <span className="admin-error-inline" role="alert">
                {logoutError}
              </span>
            )}
            <button
              className="admin-button admin-button-secondary"
              onClick={signOut}
              disabled={signingOut}
            >
              {signingOut ? "Signing out…" : "Sign out"}
            </button>
          </div>
        </header>
        <main className="admin-content">{children}</main>
      </div>
    </div>
  );
}
