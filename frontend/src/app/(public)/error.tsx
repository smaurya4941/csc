"use client";

import { ActionLink, Container } from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";

export default function ErrorPage({
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  return (
    <section className="section">
      <Container>
        <div className="empty-state">
          <span className="icon-box icon-orange">
            <Icon name="file" size={34} />
          </span>
          <h1>Something went wrong</h1>
          <p>Please try loading this page again or return to our services.</p>
          <div className="flex flex-wrap justify-center gap-3">
            <button
              className="button button-primary"
              type="button"
              onClick={reset}
            >
              Try again
            </button>
            <ActionLink href="/services" variant="outline">
              Explore services
            </ActionLink>
          </div>
        </div>
      </Container>
    </section>
  );
}
