import { LegalPage } from "@/components/ui/LegalPage";
import { pageMetadata } from "@/lib/metadata";
export async function generateMetadata() {
  return pageMetadata(
    "Privacy Policy",
    "Prachaar’s sample privacy policy.",
    "/privacy-policy",
  );
}
export default async function PrivacyPolicy() {
  return <LegalPage slug="privacy-policy" />;
}
