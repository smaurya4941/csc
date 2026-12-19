import { NotFoundContent } from "@/components/ui/NotFoundContent";
import { Header } from "@/components/layout/Header";
import { Footer } from "@/components/layout/Footer";
import { getSettings } from "@/lib/content";

export default async function NotFound() {
  return (
    <>
      <Header settings={(await getSettings())} />
      <main className="flex-1">
        <NotFoundContent />
      </main>
      <Footer />
    </>
  );
}
