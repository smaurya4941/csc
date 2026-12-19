import type { ReactNode } from "react";
import { Header } from "@/components/layout/Header";
import { FloatingActions, Footer } from "@/components/layout/Footer";
import { getSettings } from "@/lib/content";

export default async function PublicLayout({ children }: { children: ReactNode }) {
  return (
    <>
      <a className="skip-link" href="#main-content">
        Skip to content
      </a>
      <Header settings={(await getSettings())} />
      <main id="main-content" className="flex-1">
        {children}
      </main>
      <Footer />
      <FloatingActions />
    </>
  );
}
