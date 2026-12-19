import { notFoundOrRedirect } from "@/lib/redirects";
import { getCategories, getCategory, getServices } from "@/lib/content";
import { pageMetadata } from "@/lib/metadata";
import { ServiceCard } from "@/components/ui/ContentCards";
import { Container, EmptyState, PageHero } from "@/components/ui/Primitives";
import { ContactBanner } from "@/components/layout/Footer";
import { BreadcrumbStructuredData } from "@/components/ui/BreadcrumbStructuredData";

type Props = { params: Promise<{ category: string }> };

export async function generateStaticParams() {
  return (await getCategories()).map(({ slug }) => ({ category: slug }));
}

export async function generateMetadata({ params }: Props) {
  const slug = (await params).category;
  const category = await getCategory(slug);
  if (!category) return notFoundOrRedirect(`/services/${slug}`);
  return pageMetadata(
    category.name,
    category.description,
    category.path,
    category.seo,
  );
}

export default async function CategoryPage({ params }: Props) {
  const slug = (await params).category;
  const category = await getCategory(slug);
  if (!category) return notFoundOrRedirect(`/services/${slug}`);
  const services = await getServices({ category: category.slug });
  return (
    <>
      <BreadcrumbStructuredData
        items={[
          { label: "Services", path: "/services" },
          { label: category.name, path: category.path },
        ]}
      />
      <PageHero
        title={category.name}
        description={category.description}
        items={[
          { label: "Services", href: "/services" },
          { label: category.name },
        ]}
      />
      <section className="section">
        <Container>
          <div className="group-heading">
            <h2>Available services</h2>
            <span className="small-text">{services.length} services</span>
          </div>
          {services.length ? (
            <div className="card-grid">
              {services.map((service) => (
                <ServiceCard key={service.id} service={service} />
              ))}
            </div>
          ) : (
            <EmptyState
              title="Services coming soon"
              description="Contact us to discuss your requirements."
            />
          )}
        </Container>
      </section>
      <ContactBanner title="Need help choosing a service?" />
    </>
  );
}
