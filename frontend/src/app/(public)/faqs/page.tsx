import { Suspense } from "react";
import Link from "next/link";
import { getCategories, getFaqs } from "@/lib/content";
import { fixedMetadata } from "@/lib/metadata";
import { Accordion } from "@/components/ui/ContentCards";
import {
  ActionLink,
  Container,
  EmptyState,
  PageHero,
} from "@/components/ui/Primitives";
import { ContactBanner } from "@/components/layout/Footer";

export async function generateMetadata() {
  return fixedMetadata(
    "faqs",
    "Frequently Asked Questions",
    "Answers about documentation assistance, pricing and inquiries.",
    "/faqs",
  );
}
type SearchParams = Promise<{ category?: string | string[] }>;

async function FaqResults({ searchParams }: { searchParams: SearchParams }) {
  const params = await searchParams;
  const group =
    typeof params.category === "string" ? params.category : undefined;
  const categories = await getCategories();
  const faqs = await getFaqs(group);
  const groups = [
    { slug: "general", name: "General questions" },
    ...categories,
  ];
  return (
    <>
      <nav className="filter-chips faq-filters" aria-label="FAQ categories">
        <Link
          className={`filter-chip ${!group ? "selected" : ""}`}
          href="/faqs"
        >
          All questions
        </Link>
        {groups.map((category) => (
          <Link
            key={category.slug}
            href={`/faqs?category=${category.slug}`}
            className={`filter-chip ${group === category.slug ? "selected" : ""}`}
          >
            {category.name}
          </Link>
        ))}
      </nav>
      {faqs.length ? (
        <div className="faq-narrow">
          {groups.map((category) => {
            const matches = faqs.filter(
              (faq) => (faq.category?.slug ?? "general") === category.slug,
            );
            return (
              matches.length > 0 && (
                <section className="faq-group" key={category.slug}>
                  <h2>{category.name}</h2>
                  <Accordion faqs={matches} />
                </section>
              )
            );
          })}
        </div>
      ) : (
        <EmptyState
          title="No questions found"
          description="Try another category or view all questions."
        >
          <ActionLink href="/faqs">All questions</ActionLink>
        </EmptyState>
      )}
    </>
  );
}

export default async function FaqPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  return (
    <>
      <PageHero
        title="Frequently asked questions"
        description="Find answers about services, sample pricing and getting assistance."
        items={[{ label: "FAQs" }]}
      />
      <section className="section">
        <Container>
          <Suspense
            fallback={
              <div className="skeleton-card" aria-label="Loading questions" />
            }
          >
            <FaqResults searchParams={searchParams} />
          </Suspense>
        </Container>
      </section>
      <ContactBanner
        title="Didn't find your answer?"
        description="Send us a question and tell us how we can help."
      />
    </>
  );
}
