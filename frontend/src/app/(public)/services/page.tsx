import { Suspense } from "react";
import Link from "next/link";
import { fixedMetadata } from "@/lib/metadata";
import { getCategories, getServices } from "@/lib/content";
import { CategoryCard, ServiceCard } from "@/components/ui/ContentCards";
import {
  ActionLink,
  Container,
  EmptyState,
  PageHero,
  SectionHeading,
} from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";
import { ContactBanner } from "@/components/layout/Footer";

export async function generateMetadata() {
  return fixedMetadata(
    "services",
    "All Services",
    "Browse GST, business registration, citizen documentation and travel assistance.",
    "/services",
  );
}

type SearchParams = Promise<{
  q?: string | string[];
  category?: string | string[];
  featured?: string | string[];
}>;

function filterHref(category?: string, featured?: boolean, q?: string) {
  const params = new URLSearchParams();
  if (category) params.set("category", category);
  if (featured) params.set("featured", "1");
  if (q) params.set("q", q);
  return `/services${params.size ? `?${params}` : ""}`;
}

async function ServiceResults({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  const params = await searchParams;
  const q = typeof params.q === "string" ? params.q.slice(0, 100) : "";
  const category =
    typeof params.category === "string" ? params.category : undefined;
  const featured = params.featured === "1";
  const categories = await getCategories();
  const services = (await getServices({
    category,
    featured: featured || undefined,
    q,
  }));
  return (
    <>
      <div className="filter-panel">
        <form className="search-form" action="/services" method="get">
          <label className="sr-only" htmlFor="service-search">
            Search services
          </label>
          <div className="search-input">
            <Icon name="search" />
            <input
              id="service-search"
              name="q"
              defaultValue={q}
              placeholder="Search by service name"
              maxLength={100}
            />
          </div>
          {category && <input type="hidden" name="category" value={category} />}{" "}
          {featured && <input type="hidden" name="featured" value="1" />}
          <button className="button button-primary" type="submit">
            Search
          </button>
        </form>
        <nav className="filter-chips" aria-label="Service categories">
          <Link
            className={`filter-chip ${!category && !featured ? "selected" : ""}`}
            href={filterHref(undefined, false, q)}
          >
            All services
          </Link>
          <Link
            className={`filter-chip ${featured ? "selected" : ""}`}
            href={filterHref(undefined, true, q)}
          >
            GST &amp; Business
          </Link>
          {categories.map((item) => (
            <Link
              key={item.id}
              className={`filter-chip ${category === item.slug && !featured ? "selected" : ""}`}
              href={filterHref(item.slug, false, q)}
            >
              {item.name}
            </Link>
          ))}
        </nav>
      </div>
      <div className="result-line">
        <p>
          {services.length} {services.length === 1 ? "service" : "services"}
          {q ? ` matching “${q}”` : ""}
        </p>
        {(q || category || featured) && (
          <Link href="/services">Clear filters</Link>
        )}
      </div>
      {services.length ? (
        categories.map((item) => {
          const group = services.filter(
            (service) => service.category.id === item.id,
          );
          return (
            group.length > 0 && (
              <section className="service-group" key={item.id}>
                <div className="group-heading">
                  <h2>{item.name}</h2>
                  <Link href={item.path}>
                    View category <Icon name="arrow" size={16} />
                  </Link>
                </div>
                <div className="card-grid">
                  {group.map((service) => (
                    <ServiceCard key={service.id} service={service} />
                  ))}
                </div>
              </section>
            )
          );
        })
      ) : (
        <EmptyState
          title="No services found"
          description="Try a different keyword or browse all service categories."
        >
          <ActionLink href="/services">Clear filters</ActionLink>
        </EmptyState>
      )}
    </>
  );
}

export default async function ServicesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  return (
    <>
      <PageHero
        title="Explore our services"
        description="Find documentation and business assistance, with clear service details and sample prices."
        items={[{ label: "Services" }]}
      />
      <section className="section">
        <Container>
          <Suspense
            fallback={
              <div className="skeleton-grid" aria-label="Loading services">
                {[1, 2, 3].map((item) => (
                  <div className="skeleton-card" key={item} />
                ))}
              </div>
            }
          >
            <ServiceResults searchParams={searchParams} />
          </Suspense>
        </Container>
      </section>
      <section className="section section-muted">
        <Container>
          <SectionHeading title="Browse by category" />
          <div className="category-grid">
            {(await getCategories()).map((category) => (
              <CategoryCard key={category.id} category={category} />
            ))}
          </div>
        </Container>
      </section>
      <ContactBanner />
    </>
  );
}
