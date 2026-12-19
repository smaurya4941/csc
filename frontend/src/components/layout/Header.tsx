"use client";

import Link from "next/link";
import { useState } from "react";
import type { PublicSettings } from "@/types/content";
import { Container, ContactAction } from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";

const links = [
  { href: "/", label: "Home" },
  { href: "/services?featured=1", label: "GST & Business", featured: true },
  { href: "/services", label: "Services" },
  { href: "/about", label: "About" },
  { href: "/blog", label: "Blog" },
  { href: "/faqs", label: "FAQ" },
  { href: "/contact", label: "Contact" },
];

export function Brand({ name }: { name: string }) {
  return (
    <Link href="/" className="brand" aria-label={`${name} home`}>
      <span className="brand-mark" aria-hidden="true">
        P<span>.</span>
      </span>
      <span>
        {name}
        <small>Documentation &amp; Business</small>
      </span>
    </Link>
  );
}

export function Header({ settings }: { settings: PublicSettings }) {
  const [open, setOpen] = useState(false);
  return (
    <>
      <div className="top-bar">
        <Container className="top-bar-inner">
          <span>
            <Icon name="pin" size={15} />
            {settings.address ?? "Contact address pending"}
          </span>
          <div>
            <span>
              <Icon name="phone" size={15} />
              {settings.phones[0] ?? "Phone pending"}
            </span>
            <span>
              <Icon name="mail" size={15} />
              {settings.email ?? "Email pending"}
            </span>
            <span>
              <Icon name="clock" size={15} />
              {settings.working_hours ?? "Hours pending"}
            </span>
          </div>
        </Container>
      </div>
      <header className="site-header">
        <Container className="nav-inner">
          <Brand name={settings.site_name} />
          <nav className="desktop-nav" aria-label="Main navigation">
            {links.map((link) => (
              <Link
                key={link.href}
                className={link.featured ? "nav-featured" : ""}
                href={link.href}
              >
                {link.label}
              </Link>
            ))}
          </nav>
          <div className="header-actions">
            <div className="desktop-call">
              <ContactAction settings={settings} kind="call" />
            </div>
            <div className="mobile-call">
              <ContactAction settings={settings} kind="call" compact />
            </div>
            <button
              className="menu-button"
              type="button"
              aria-label={open ? "Close menu" : "Open menu"}
              aria-expanded={open}
              aria-controls="mobile-nav"
              onClick={() => setOpen(!open)}
            >
              <Icon name={open ? "close" : "menu"} size={26} />
            </button>
          </div>
        </Container>
        {open && (
          <nav
            id="mobile-nav"
            className="mobile-nav"
            aria-label="Mobile navigation"
            onKeyDown={(event) => {
              if (event.key === "Escape") setOpen(false);
            }}
          >
            <Container>
              {links.map((link) => (
                <Link
                  key={link.href}
                  className={link.featured ? "nav-featured" : ""}
                  href={link.href}
                  onClick={() => setOpen(false)}
                >
                  {link.label}
                  <Icon name="chevron" size={17} />
                </Link>
              ))}
            </Container>
          </nav>
        )}
      </header>
      {settings.is_demo && (
        <div className="demo-banner">
          Website preview · All business content, prices and statistics are
          illustrative.
        </div>
      )}
    </>
  );
}
