import Link from "next/link";
import { getCategories, getSettings } from "@/lib/content";
import {
  ActionLink,
  Container,
  ContactAction,
} from "@/components/ui/Primitives";
import { Icon } from "@/components/ui/Icon";
import { Brand } from "./Header";

export async function Footer() {
  const settings = await getSettings();
  return (
    <footer className="site-footer">
      <Container>
        <div className="footer-grid">
          <div className="footer-brand">
            <Brand name={settings.site_name} />
            <p>{settings.footer_text}</p>
            <ActionLink href="/contact" variant="ghost">
              Send an inquiry <Icon name="arrow" size={18} />
            </ActionLink>
          </div>
          <div>
            <h2>Our services</h2>
            <ul>
              {(await getCategories()).map((category) => (
                <li key={category.id}>
                  <Link href={category.path}>{category.name}</Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <h2>Company</h2>
            <ul>
              <li>
                <Link href="/about">About us</Link>
              </li>
              <li>
                <Link href="/blog">Blog</Link>
              </li>
              <li>
                <Link href="/faqs">FAQs</Link>
              </li>
              <li>
                <Link href="/contact">Contact</Link>
              </li>
              <li>
                <Link href="/privacy-policy">Privacy Policy</Link>
              </li>
              <li>
                <Link href="/terms-and-conditions">Terms &amp; Conditions</Link>
              </li>
              <li>
                <Link href="/disclaimer">Disclaimer</Link>
              </li>
            </ul>
          </div>
          <div>
            <h2>Get in touch</h2>
            <ul className="footer-contact">
              <li>
                <Icon name="phone" size={18} />
                <span>
                  {settings.phones.join(", ") || "Phone number pending"}
                </span>
              </li>
              <li>
                <Icon name="mail" size={18} />
                <span>{settings.email}</span>
              </li>
              <li>
                <Icon name="pin" size={18} />
                <span>{settings.address}</span>
              </li>
              <li>
                <Icon name="clock" size={18} />
                <span>{settings.working_hours}</span>
              </li>
            </ul>
          </div>
        </div>
        <div className="footer-bottom">
          <p>{settings.disclaimer_text}</p>
          <p>
            © {new Date(settings.updated_at).getUTCFullYear()}{" "}
            {settings.site_name}
          </p>
        </div>
      </Container>
    </footer>
  );
}

export async function FloatingActions() {
  const settings = await getSettings();
  return (
    <aside className="floating-actions" aria-label="Contact actions">
      <ContactAction settings={settings} kind="whatsapp" compact />
      <ContactAction settings={settings} kind="call" compact />
    </aside>
  );
}

export async function ContactBanner({
  title = "Ready to get started?",
  description = "Tell us what you need and we’ll guide you through the next steps.",
}: {
  title?: string;
  description?: string;
}) {
  const settings = await getSettings();
  return (
    <section className="section cta-section">
      <Container>
        <div className="cta-banner">
          <div>
            <h2>{title}</h2>
            <p>{description}</p>
          </div>
          <div className="cta-actions">
            <ActionLink href="/contact" variant="accent">
              Send an inquiry <Icon name="arrow" size={19} />
            </ActionLink>
            <ContactAction settings={settings} kind="whatsapp" />
          </div>
        </div>
      </Container>
    </section>
  );
}
