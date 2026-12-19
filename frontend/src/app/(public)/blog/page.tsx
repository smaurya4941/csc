import { Suspense } from "react";
import Link from "next/link";
import { getBlogs } from "@/lib/content";
import { fixedMetadata } from "@/lib/metadata";
import { BlogCard } from "@/components/ui/ContentCards";
import { Container, PageHero, EmptyState } from "@/components/ui/Primitives";
import { ContactBanner } from "@/components/layout/Footer";

export async function generateMetadata() {
  return fixedMetadata(
    "blog",
    "Blog & Guides",
    "Browse Prachaar’s sample service guides and documentation tips.",
    "/blog",
  );
}

type SearchParams = Promise<{ page?: string | string[] }>;

async function BlogResults({ searchParams }: { searchParams: SearchParams }) {
  const { page: query } = await searchParams;
  const blogs = await getBlogs();
  const perPage = 2;
  const totalPages = Math.max(1, Math.ceil(blogs.length / perPage));
  const requested =
    typeof query === "string" && /^\d+$/.test(query) ? Number(query) : 1;
  const page = Math.max(1, Math.min(totalPages, requested));
  const current = blogs.slice((page - 1) * perPage, page * perPage);
  return (
    <>
      {current.length ? (
        <>
          <div className="result-line">
            <p>{blogs.length} articles</p>
            <span>
              Page {page} of {totalPages}
            </span>
          </div>
          <div className="card-grid">
            {current.map((blog, index) => (
              <BlogCard
                key={blog.id}
                blog={blog}
                index={(page - 1) * perPage + index}
              />
            ))}
          </div>
          {totalPages > 1 && (
            <nav aria-label="Article pages" className="pagination">
              {Array.from({ length: totalPages }, (_, index) => (
                <Link
                  key={index}
                  href={index === 0 ? "/blog" : `/blog?page=${index + 1}`}
                  className={`filter-chip ${page === index + 1 ? "selected" : ""}`}
                  aria-current={page === index + 1 ? "page" : undefined}
                >
                  {index + 1}
                </Link>
              ))}
            </nav>
          )}
        </>
      ) : (
        <EmptyState description="New articles will appear here." />
      )}
    </>
  );
}

export default async function BlogPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  return (
    <>
      <PageHero
        title="Blog & guides"
        description="Simple, useful sample guides to prepare for your documentation needs."
        items={[{ label: "Blog" }]}
      />
      <section className="section">
        <Container>
          <Suspense
            fallback={
              <div className="skeleton-grid" aria-label="Loading articles">
                <div className="skeleton-card" />
                <div className="skeleton-card" />
              </div>
            }
          >
            <BlogResults searchParams={searchParams} />
          </Suspense>
        </Container>
      </section>
      <ContactBanner />
    </>
  );
}
