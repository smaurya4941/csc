import { notFoundOrRedirect } from "@/lib/redirects";
import { getBlogs, getBlog } from "@/lib/content";
import { pageMetadata } from "@/lib/metadata";
import {
  ActionLink,
  Container,
  PageHero,
  TextParagraphs,
} from "@/components/ui/Primitives";
import { BlogCard, ServiceCard } from "@/components/ui/ContentCards";
import { Icon } from "@/components/ui/Icon";
import { ContactBanner } from "@/components/layout/Footer";
import { BreadcrumbStructuredData } from "@/components/ui/BreadcrumbStructuredData";

type Props = { params: Promise<{ slug: string }> };
export async function generateStaticParams() {
  return (await getBlogs()).map(({ slug }) => ({ slug }));
}
export async function generateMetadata({ params }: Props) {
  const slug = (await params).slug;
  const post = await getBlog(slug);
  if (!post) return notFoundOrRedirect(`/blog/${slug}`);
  return pageMetadata(post.title, post.excerpt, post.path, post.seo);
}

export default async function BlogDetailPage({ params }: Props) {
  const slug = (await params).slug;
  const post = await getBlog(slug);
  if (!post) return notFoundOrRedirect(`/blog/${slug}`);
  const date = new Intl.DateTimeFormat("en-IN", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "Asia/Kolkata",
  }).format(new Date(post.published_at));
  return (
    <>
      <BreadcrumbStructuredData
        items={[
          { label: "Blog", path: "/blog" },
          { label: post.title, path: post.path },
        ]}
      />
      <PageHero
        title={post.title}
        description={post.excerpt}
        items={[{ label: "Blog", href: "/blog" }, { label: post.title }]}
      >
        <div className="page-chips">
          <span>
            <Icon name="people" size={17} />
            {post.author_name}
          </span>
          <span>
            <Icon name="clock" size={17} />
            {date}
          </span>
        </div>
      </PageHero>
      <article className="section article-section">
        <Container>
          <div className="article-column">
            <div className="article-art">
              <Icon name="book" size={82} />
            </div>
            <p className="eyebrow">Sample article</p>
            <TextParagraphs text={post.content} />
            <ActionLink href="/contact" variant="primary">
              Ask us a question <Icon name="arrow" size={18} />
            </ActionLink>
          </div>
        </Container>
      </article>
      {post.related_services.length > 0 && (
        <section className="section section-muted">
          <Container>
            <h2 className="related-heading">Related services</h2>
            <div className="card-grid">
              {post.related_services.map((service) => (
                <ServiceCard key={service.id} service={service} />
              ))}
            </div>
          </Container>
        </section>
      )}
      {post.related_posts.length > 0 && (
        <section className="section">
          <Container>
            <h2 className="related-heading">More guides</h2>
            <div className="card-grid">
              {post.related_posts.map((blog, index) => (
                <BlogCard key={blog.id} blog={blog} index={index} />
              ))}
            </div>
          </Container>
        </section>
      )}
      <ContactBanner />
    </>
  );
}
