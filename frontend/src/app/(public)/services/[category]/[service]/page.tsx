import { notFoundOrRedirect } from "@/lib/redirects";
import { getServices, getService, getSettings } from "@/lib/content";
import { pageMetadata } from "@/lib/metadata";
import { Accordion, PriceTag, ServiceCard } from "@/components/ui/ContentCards";
import {
  ActionLink,
  ContactAction,
  Container,
  PageHero,
  TextParagraphs,
} from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";
import { InquiryForm } from "@/components/inquiries/InquiryForm";
import { ContactBanner } from "@/components/layout/Footer";
import { BreadcrumbStructuredData } from "@/components/ui/BreadcrumbStructuredData";

type Props = { params: Promise<{ category: string; service: string }> };
export async function generateStaticParams() {
  return (await getServices()).map((item) => ({
    category: item.category.slug,
    service: item.slug,
  }));
}
export async function generateMetadata({ params }: Props) {
  const { category, service } = await params;
  const item = await getService(category, service);
  if (!item) return notFoundOrRedirect(`/services/${category}/${service}`);
  return pageMetadata(item.name, item.short_description, item.path, item.seo);
}

export default async function ServicePage({ params }: Props) {
  const { category, service } = await params;
  const item = await getService(category, service);
  if (!item) return notFoundOrRedirect(`/services/${category}/${service}`);
  const settings = await getSettings();
  const documentGroups = [
    ...new Set(item.required_documents.map((document) => document.group_name)),
  ];
  return (
    <>
      <BreadcrumbStructuredData
        items={[
          { label: "Services", path: "/services" },
          { label: item.category.name, path: item.category.path },
          { label: item.name, path: item.path },
        ]}
      />
      <PageHero
        title={item.name}
        description={item.short_description}
        items={[
          { label: "Services", href: "/services" },
          { label: item.category.name, href: item.category.path },
          { label: item.name },
        ]}
      >
        <div className="page-chips">
          {item.turnaround && (
            <span>
              <Icon name="clock" size={16} />
              {item.turnaround}
            </span>
          )}
          <span>
            <Icon name="check" size={16} /> Document checklist
          </span>
          <span>
            <Icon name="shield" size={16} /> Guidance and support
          </span>
        </div>
      </PageHero>
      <section className="section service-detail-section">
        <Container className="service-detail">
          <div className="detail-main">
            <article className="content-panel">
              <h2>About this service</h2>
              <TextParagraphs text={item.description} />
              <p className="inline-note">
                <Icon name="shield" size={19} />
                {settings.disclaimer_text}
              </p>
            </article>
            <article className="content-panel">
              <h2>Required documents</h2>
              <p>
                Illustrative checklist to help you prepare. Confirm the final
                requirements with the team.
              </p>
              {documentGroups.map((group) => (
                <div key={group ?? "general"} className="document-group">
                  {group && <h3>{group}</h3>}
                  <ul className="document-checklist">
                    {item.required_documents
                      .filter((document) => document.group_name === group)
                      .map((document) => (
                        <li key={document.id}>
                          <span className="check-circle">
                            <Icon name="check" size={16} />
                          </span>
                          <div>
                            {document.name}
                            {document.note && <small>{document.note}</small>}
                          </div>
                        </li>
                      ))}
                  </ul>
                </div>
              ))}
              <p className="small-text mt-4">
                Do not submit these documents through the website.
              </p>
            </article>
            <article className="content-panel">
              <h2>How the process works</h2>
              <ol className="timeline">
                {item.steps.map((step, index) => (
                  <li key={step.id}>
                    <span>{index + 1}</span>
                    <div>
                      <h3>{step.title}</h3>
                      <p>{step.description}</p>
                    </div>
                  </li>
                ))}
              </ol>
            </article>
            {item.faqs.length > 0 && (
              <article className="content-panel">
                <h2>Frequently asked questions</h2>
                <Accordion faqs={item.faqs} />
              </article>
            )}
            {item.related_services.length > 0 && (
              <section>
                <h2 className="related-heading">Related services</h2>
                <div className="related-grid">
                  {item.related_services.map((related) => (
                    <ServiceCard key={related.id} service={related} />
                  ))}
                </div>
              </section>
            )}
          </div>
          <aside className="detail-aside" id="inquire">
            <div className="sticky-panel">
              <div className="detail-price">
                <span className="eyebrow">Sample service fee</span>
                <PriceTag price={item.price} />
                <p>{item.price.note}</p>
              </div>
              <InquiryForm
                type="service"
                services={[item]}
                selected={item.id}
                sourcePath={item.path}
                policyVersion={settings.privacy_policy_version}
              />
              <div className="detail-contact">
                <ContactAction
                  settings={settings}
                  kind="whatsapp"
                  service={item.name}
                />
                <ContactAction settings={settings} kind="call" />
              </div>
            </div>
          </aside>
        </Container>
      </section>
      <ContactBanner />
      <div className="service-mobile-bar" aria-label="Service actions">
        <ContactAction settings={settings} kind="call" />
        <ContactAction
          settings={settings}
          kind="whatsapp"
          service={item.name}
        />
        <ActionLink href="#inquire" variant="primary">
          Inquire
        </ActionLink>
      </div>
    </>
  );
}
