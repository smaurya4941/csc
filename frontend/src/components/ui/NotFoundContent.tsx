import { ActionLink, Container } from "./Primitives";
import { Icon } from "./Icon";

export function NotFoundContent() {
  return (
    <section className="section">
      <Container>
        <div className="empty-state">
          <span className="icon-box icon-indigo">
            <Icon name="file" size={34} />
          </span>
          <h1>Page not found</h1>
          <p>The page you requested may have moved or is unavailable.</p>
          <div className="flex flex-wrap justify-center gap-3">
            <ActionLink href="/">Back to home</ActionLink>
            <ActionLink variant="outline" href="/services">
              Explore services
            </ActionLink>
          </div>
        </div>
      </Container>
    </section>
  );
}
