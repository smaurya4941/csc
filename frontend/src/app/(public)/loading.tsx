import { Container } from "@/components/ui/Primitives";
export default async function Loading() {
  return (
    <section className="section">
      <Container>
        <div className="skeleton-heading" aria-label="Loading page" />
        <div className="skeleton-grid">
          {[1, 2, 3].map((item) => (
            <div className="skeleton-card" key={item} />
          ))}
        </div>
      </Container>
    </section>
  );
}
