import { getLegalPage } from "@/lib/content";
import { notFound } from "next/navigation";
import { Container, PageHero, TextParagraphs } from "./Primitives";

export async function LegalPage({ slug }: { slug: string }) {
  const page = await getLegalPage(slug);
  if (!page) notFound();
  const date = new Intl.DateTimeFormat("en-IN", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "Asia/Kolkata",
  }).format(new Date(page.updated_at));
  return (
    <>
      <PageHero
        title={page.title}
        description={`Last updated ${date}`}
        items={[{ label: page.title }]}
      />
      <section className="section">
        <Container>
          <article className="article-column">
            <p className="eyebrow">Draft website preview</p>
            <TextParagraphs text={page.content} />
          </article>
        </Container>
      </section>
    </>
  );
}
