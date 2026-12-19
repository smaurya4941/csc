import { getSettings } from "@/lib/content";
import { fixedMetadata } from "@/lib/metadata";
import {
  Container,
  PageHero,
  SectionHeading,
  TextParagraphs,
} from "@/components/ui/Primitives";
import { IconTile } from "@/components/ui/ContentCards";
import { Icon } from "@/components/ui/Icon";
import { ContactBanner } from "@/components/layout/Footer";

export async function generateMetadata() {
  return fixedMetadata(
    "about",
    "About Us",
    "Learn about Prachaar and its documentation assistance services.",
    "/about",
  );
}

export default async function AboutPage() {
  const settings = await getSettings();
  return (
    <>
      <PageHero
        title={`About ${settings.site_name}`}
        description="Helping individuals and businesses navigate documentation with confidence."
        items={[{ label: "About us" }]}
      />
      <section className="section">
        <Container className="split-grid">
          <div>
            <span className="eyebrow">Our story</span>
            <h2>Making documentation approachable</h2>
            <TextParagraphs text={settings.about_story} />
          </div>
          <div className="about-art">
            <Icon name="people" size={82} />
            <span className="about-art-mark">P.</span>
            <span>Guidance · Clarity · Care</span>
          </div>
        </Container>
      </section>
      <section className="section section-muted">
        <Container>
          <SectionHeading
            eyebrow="Our mission"
            title="Clear guidance at every step"
            description={settings.about_mission}
            center
          />
          <div className="card-grid">
            {settings.about_values.map((value, index) => (
              <article className="content-panel" key={value.title}>
                <IconTile
                  icon={["book", "people", "shield"][index]}
                  index={index}
                />
                <h3 className="mt-4">{value.title}</h3>
                <p>{value.description}</p>
              </article>
            ))}
          </div>
        </Container>
      </section>
      <section className="section">
        <Container>
          <SectionHeading
            title="Prachaar in numbers"
            description="Sample figures for the design preview."
          />
          <div className="stats-panel static-stats">
            {settings.statistics.map((item) => (
              <div key={item.label}>
                <strong>{item.value}</strong>
                <span>{item.label}</span>
              </div>
            ))}
          </div>
        </Container>
      </section>
      <section className="section section-muted">
        <Container>
          <SectionHeading
            title="Meet the team"
            description="Illustrative team profiles for the website preview."
          />
          <div className="team-grid">
            {settings.team.map((member, index) => (
              <article
                className="content-panel team-card"
                key={member.display_name}
              >
                <IconTile icon="people" index={index} />
                <h3>{member.display_name}</h3>
                <span className="eyebrow">{member.role}</span>
                <p>{member.description}</p>
              </article>
            ))}
          </div>
          {settings.credentials.length > 0 && (
            <ul className="credential-list">
              {settings.credentials.map((credential) => (
                <li key={credential}>{credential}</li>
              ))}
            </ul>
          )}
        </Container>
      </section>
      <ContactBanner />
    </>
  );
}
