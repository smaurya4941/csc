import { getServices, getSettings } from "@/lib/content";
import { fixedMetadata } from "@/lib/metadata";
import {
  ActionLink,
  Container,
  ContactAction,
  PageHero,
} from "@/components/ui/Primitives";
import { IconTile } from "@/components/ui/ContentCards";
import { Icon } from "@/components/ui/Icon";
import { InquiryForm } from "@/components/inquiries/InquiryForm";

export async function generateMetadata() {
  return fixedMetadata(
    "contact",
    "Contact Us",
    "Get in touch about Prachaar’s service and documentation assistance.",
    "/contact",
  );
}

export default async function ContactPage() {
  const settings = await getSettings();
  const details = [
    {
      icon: "phone",
      title: "Phone",
      value: settings.phones.join(", ") || "Phone number pending",
    },
    {
      icon: "message",
      title: "WhatsApp",
      value: settings.whatsapp_number || "WhatsApp number pending",
    },
    {
      icon: "mail",
      title: "Email",
      value: settings.email || "Email address pending",
    },
    {
      icon: "pin",
      title: "Office address",
      value: settings.address || "Address pending",
    },
    {
      icon: "clock",
      title: "Working hours",
      value: settings.working_hours || "Hours pending",
    },
  ];
  return (
    <>
      <PageHero
        title="Contact us"
        description="Tell us about the service you need. We’ll help you understand the next steps."
        items={[{ label: "Contact" }]}
      />
      <section className="section">
        <Container className="contact-grid">
          <div>
            <h2>Get in touch</h2>
            <p className="muted-text mt-2 mb-6">
              Contact details below are placeholders for the preview.
            </p>
            <div className="contact-cards">
              {details.map((detail, index) => (
                <div className="contact-card" key={detail.title}>
                  <IconTile icon={detail.icon} index={index} />
                  <div>
                    <h3>{detail.title}</h3>
                    <p>{detail.value}</p>
                  </div>
                </div>
              ))}
            </div>
            <div className="contact-buttons">
              <ContactAction settings={settings} kind="call" />
              <ContactAction settings={settings} kind="whatsapp" />
            </div>
            <div className="map-placeholder">
              <Icon name="pin" size={32} />
              <p>{settings.address}</p>
              {settings.map_url && !settings.is_demo ? (
                <a className="card-link" href={settings.map_url}>
                  Get directions <Icon name="arrow" size={17} />
                </a>
              ) : (
                <span className="small-text">
                  Map location will be added before launch.
                </span>
              )}
            </div>
          </div>
          <div className="contact-form-panel">
            <InquiryForm
              type="general"
              services={await getServices()}
              policyVersion={settings.privacy_policy_version}
            />
          </div>
        </Container>
      </section>
      <section className="section section-muted">
        <Container className="flex flex-wrap items-center justify-between gap-5">
          <div>
            <h2>Have a question?</h2>
            <p className="muted-text mt-2">
              Explore answers about services, pricing and required documents.
            </p>
          </div>
          <ActionLink href="/faqs" variant="outline">
            Read FAQs <Icon name="arrow" size={18} />
          </ActionLink>
        </Container>
      </section>
    </>
  );
}
