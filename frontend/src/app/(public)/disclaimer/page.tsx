import { LegalPage } from "@/components/ui/LegalPage";
import { pageMetadata } from "@/lib/metadata";
export async function generateMetadata() {
  return pageMetadata(
    "Disclaimer",
    "Prachaar’s demonstration website disclaimer.",
    "/disclaimer",
  );
}
export default async function Disclaimer() {
  return <LegalPage slug="disclaimer" />;
}
