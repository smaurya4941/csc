import Link from "next/link";
import type { ReactNode } from "react";
import type { PublicSettings } from "@/types/content";
import { Icon } from "./Icon";

export function Container({
  children,
  className = "",
}: {
  children: ReactNode;
  className?: string;
}) {
  return <div className={`site-container ${className}`}>{children}</div>;
}

export function ActionLink({
  href,
  children,
  variant = "primary",
  className = "",
}: {
  href: string;
  children: ReactNode;
  variant?: "primary" | "accent" | "outline" | "ghost" | "whatsapp";
  className?: string;
}) {
  return (
    <Link className={`button button-${variant} ${className}`} href={href}>
      {children}
    </Link>
  );
}

export function ContactAction({
  settings,
  kind,
  variant,
  service,
  compact = false,
}: {
  settings: PublicSettings;
  kind: "call" | "whatsapp";
  variant?: "primary" | "accent" | "ghost" | "whatsapp";
  service?: string;
  compact?: boolean;
}) {
  const number =
    kind === "call" ? settings.phones[0] : settings.whatsapp_number;
  const label = kind === "call" ? "Call Now" : "WhatsApp";
  const classes = `button button-${variant ?? (kind === "call" ? "accent" : "whatsapp")} ${compact ? "button-compact" : ""}`;
  const content = (
    <>
      <Icon name={kind === "call" ? "phone" : "message"} size={20} />
      {compact ? <span className="sr-only">{label}</span> : label}
    </>
  );
  if (settings.is_demo || !number)
    return (
      <button
        type="button"
        className={`${classes} demo-action`}
        disabled
        aria-label={`${label} unavailable in demo`}
        title="Contact details will be added before launch"
      >
        {content}
      </button>
    );
  const href =
    kind === "call"
      ? `tel:${number}`
      : `https://wa.me/${number.replace(/\D/g, "")}${service ? `?text=${encodeURIComponent(`Hi ${settings.site_name}, I would like assistance with ${service}.`)}` : ""}`;
  return (
    <a className={classes} href={href}>
      {content}
    </a>
  );
}

export function SectionHeading({
  eyebrow,
  title,
  description,
  center = false,
}: {
  eyebrow?: string;
  title: string;
  description?: string;
  center?: boolean;
}) {
  return (
    <div className={`section-heading ${center ? "center-heading" : ""}`}>
      {eyebrow && <span className="eyebrow">{eyebrow}</span>}
      <h2>{title}</h2>
      {description && <p>{description}</p>}
    </div>
  );
}

export function Breadcrumbs({
  items,
}: {
  items: { label: string; href?: string }[];
}) {
  return (
    <nav className="breadcrumbs" aria-label="Breadcrumb">
      <ol>
        <li>
          <Link href="/">Home</Link>
        </li>
        {items.map((item) => (
          <li key={item.label}>
            <Icon name="chevron" size={14} />
            {item.href ? (
              <Link href={item.href}>{item.label}</Link>
            ) : (
              <span aria-current="page">{item.label}</span>
            )}
          </li>
        ))}
      </ol>
    </nav>
  );
}

export function PageHero({
  title,
  description,
  items,
  children,
}: {
  title: string;
  description?: string;
  items: { label: string; href?: string }[];
  children?: ReactNode;
}) {
  return (
    <section className="page-hero">
      <Container>
        <Breadcrumbs items={items} />
        <div className="page-hero-content">
          <h1>{title}</h1>
          {description && <p>{description}</p>}
          {children}
        </div>
      </Container>
    </section>
  );
}

export function EmptyState({
  title = "Nothing found",
  description,
  children,
}: {
  title?: string;
  description: string;
  children?: ReactNode;
}) {
  return (
    <div className="empty-state">
      <span className="icon-box icon-indigo">
        <Icon name="search" size={30} />
      </span>
      <h2>{title}</h2>
      <p>{description}</p>
      {children}
    </div>
  );
}

export function TextParagraphs({ text }: { text: string }) {
  return (
    <div className="prose-copy">
      {text
        .split(/\n\s*\n/)
        .filter(Boolean)
        .map((paragraph, index) => (
          <p key={index}>{paragraph}</p>
        ))}
    </div>
  );
}
