import { LegalPage } from "@/components/ui/LegalPage";
import { pageMetadata } from "@/lib/metadata";
export async function generateMetadata() {
  return pageMetadata(
    "Terms and Conditions",
    "Prachaar’s sample terms and conditions.",
    "/terms-and-conditions",
  );
}
export default async function TermsAndConditions() {
  return <LegalPage slug="terms-and-conditions" />;
}
