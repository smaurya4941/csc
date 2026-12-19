import {
  getBlogs,
  getCategories,
  getFaqs,
  getServices,
  getSettings,
} from "@/lib/content";
import { fixedMetadata } from "@/lib/metadata";
import {
  Accordion,
  BlogCard,
  CategoryCard,
  IconTile,
  ServiceCard,
} from "@/components/ui/ContentCards";
import {
  ActionLink,
  ContactAction,
  Container,
  SectionHeading,
} from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";
import { Reveal } from "@/components/ui/Reveal";
import { InquiryForm } from "@/components/inquiries/InquiryForm";
import { ContactBanner } from "@/components/layout/Footer";

export async function generateMetadata() {
  return fixedMetadata(
    "home",
    "GST & Business Documentation Assistance",
    "Explore GST, business registration and citizen documentation services with Prachaar.",
    "/",
  );
}

export default async function Home() {
  const settings = await getSettings();
  const services = await getServices();
  const [headline, highlight] = settings.hero_headline.split(" — ");
  const business = await getServices({ featured: true });
  const citizen = await getServices({ featured: false });

  return (
    <>
      <section className="hero">
        <Container className="hero-grid">
          <div className="hero-content">
            <span className="hero-kicker">
              <span className="status-dot" /> Documentation made easier
            </span>
            <h1>
              {headline}
              {highlight && (
                <>
                  {" "}
                  — <span>{highlight}</span>
                </>
              )}
            </h1>
            <p>{settings.hero_description}</p>
            <div className="hero-actions">
              <ActionLink variant="accent" href="/services?featured=1">
                Explore GST Services <Icon name="arrow" size={21} />
              </ActionLink>
              <ContactAction
                settings={settings}
                kind="whatsapp"
                variant="ghost"
              />
            </div>
            <div className="trust-items">
              {settings.hero_trust_items.map((item) => (
                <span key={item}>
                  <Icon name="check" size={17} />
                  {item}
                </span>
              ))}
            </div>
          </div>
          <div className="hero-form-wrap">
            <InquiryForm
              type="callback"
              services={services}
              policyVersion={settings.privacy_policy_version}
              className="hero-form"
            />
          </div>
        </Container>
      </section>
      <div className="stats-wrap">
        <Container>
          <div className="stats-panel">
            {settings.statistics.map((item) => (
              <div key={item.label}>
                <strong>{item.value}</strong>
                <span>{item.label}</span>
              </div>
            ))}
          </div>
          <p className="stats-note">Sample statistics for design preview</p>
        </Container>
      </div>
      <section className="section business-section">
        <Container>
          <Reveal>
            <div className="section-top">
              <SectionHeading
                eyebrow="Business & GST"
                title="Everything your business needs"
                description="Explore our featured business registration and compliance assistance services."
              />
              <ActionLink href="/services?featured=1" variant="outline">
                All business services <Icon name="arrow" size={19} />
              </ActionLink>
            </div>
            <div className="card-grid">
              {business.slice(0, 6).map((service) => (
                <ServiceCard key={service.id} service={service} />
              ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section section-muted">
        <Container>
          <Reveal>
            <div className="section-top">
              <SectionHeading
                eyebrow="Citizen services"
                title="Personal documents, made simple"
                description="Find guidance for everyday documentation and travel needs."
              />
              <ActionLink href="/services" variant="outline">
                View all services <Icon name="arrow" size={19} />
              </ActionLink>
            </div>
            <div className="card-grid">
              {citizen.map((service) => (
                <ServiceCard
                  key={service.id}
                  service={service}
                  priced={false}
                />
              ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section category-section">
        <Container>
          <Reveal>
            <SectionHeading
              eyebrow="Browse by category"
              title="What can we help you with?"
            />
            <div className="category-grid">
              {(await getCategories()).map((category) => (
                <CategoryCard key={category.id} category={category} />
              ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section step-section section-muted">
        <Container>
          <Reveal>
            <SectionHeading
              eyebrow="How it works"
              title="Four simple steps"
              description="Get the assistance you need with a straightforward process."
              center
            />
            <div className="steps-grid">
              {settings.home_steps.map((step, index) => (
                <div className="step-card" key={step.title}>
                  <div className="step-number">0{index + 1}</div>
                  <h3>{step.title}</h3>
                  <p>{step.description}</p>
                </div>
              ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section">
        <Container>
          <Reveal>
            <SectionHeading
              eyebrow="Customer experiences"
              title="What people say about Prachaar"
              description="Illustrative testimonials for the website preview."
            />
            <div className="card-grid">
              {settings.testimonials.map((testimonial, index) => (
                <article
                  key={testimonial.display_name}
                  className="testimonial-card"
                >
                  <div
                    className="rating"
                    aria-label={`${testimonial.rating} out of 5 stars`}
                  >
                    {Array.from({ length: testimonial.rating }, (_, i) => (
                      <Icon key={i} name="star" size={18} />
                    ))}
                  </div>
                  <p>“{testimonial.quote}”</p>
                  <div className="testimonial-person">
                    <IconTile icon="people" index={index} />
                    <div>
                      <strong>{testimonial.display_name}</strong>
                      <span>{testimonial.role} · Demo</span>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section section-muted">
        <Container>
          <Reveal>
            <div className="section-top">
              <SectionHeading
                eyebrow="From the blog"
                title="Guides to keep you informed"
                description="Explore sample guides and preparation tips."
              />
              <ActionLink href="/blog" variant="outline">
                View all articles <Icon name="arrow" size={19} />
              </ActionLink>
            </div>
            <div className="card-grid">
              {(await getBlogs())
                .slice(0, 3)
                .map((blog, index) => (
                  <BlogCard key={blog.id} blog={blog} index={index} />
                ))}
            </div>
          </Reveal>
        </Container>
      </section>
      <section className="section">
        <Container>
          <Reveal>
            <SectionHeading
              eyebrow="FAQ"
              title="Frequently asked questions"
              description="Find answers to common questions before getting started."
              center
            />
            <div className="faq-narrow">
              <Accordion faqs={(await getFaqs()).slice(0, 4)} />
              <div className="text-center mt-7">
                <ActionLink href="/faqs" variant="outline">
                  View all FAQs <Icon name="arrow" size={19} />
                </ActionLink>
              </div>
            </div>
          </Reveal>
        </Container>
      </section>
      <ContactBanner title="Talk to Prachaar today." />
    </>
  );
}
