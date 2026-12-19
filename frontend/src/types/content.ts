export type Timestamp = string;
export type Image = {
  id: number;
  url: string;
  alt_text: string;
  width: number;
  height: number;
};
export type Seo = { title: string | null; description: string | null };
export type CategoryRef = {
  id: number;
  name: string;
  slug: string;
  path: string;
};
export type Price = {
  type: "fixed" | "starting_from" | "contact_us";
  amount: string | null;
  currency: "INR";
  unit: string | null;
  note: string | null;
};
export type Category = CategoryRef & {
  description: string;
  icon_key: string | null;
  image: Image | null;
  is_featured: boolean;
  sort_order: number;
  seo: Seo;
  updated_at: Timestamp;
};
export type ServiceSummary = {
  id: number;
  name: string;
  slug: string;
  path: string;
  category: CategoryRef;
  short_description: string;
  icon_key: string | null;
  price: Price;
  turnaround: string | null;
  is_featured: boolean;
  sort_order: number;
  seo: Seo;
  updated_at: Timestamp;
};
export type ServiceStep = {
  id: number;
  title: string;
  description: string | null;
  sort_order: number;
};
export type ServiceDocument = {
  id: number;
  name: string;
  note: string | null;
  group_name: string | null;
  sort_order: number;
};
export type Faq = {
  id: number;
  question: string;
  answer: string;
  category: CategoryRef | null;
  service: { id: number; name: string; path: string } | null;
  sort_order: number;
};
export type ServiceDetail = ServiceSummary & {
  description: string;
  steps: ServiceStep[];
  required_documents: ServiceDocument[];
  faqs: Faq[];
  related_services: ServiceSummary[];
};
export type BlogSummary = {
  id: number;
  title: string;
  slug: string;
  path: string;
  excerpt: string;
  author_name: string;
  featured_image: Image | null;
  published_at: Timestamp;
  seo: Seo;
  updated_at: Timestamp;
};
export type BlogDetail = BlogSummary & {
  content: string;
  related_services: ServiceSummary[];
  related_posts: BlogSummary[];
};
export type LegalPage = {
  slug: "privacy-policy" | "terms-and-conditions" | "disclaimer";
  title: string;
  content: string;
  path: string;
  version: number;
  seo: Seo;
  updated_at: Timestamp;
};
export type TextBlock = { title: string; description: string };
export type FixedPage =
  "home" | "services" | "about" | "contact" | "blog" | "faqs";
export type PublicSettings = {
  site_name: string;
  tagline: string;
  logo: Image | null;
  favicon: Image | null;
  is_demo: boolean;
  phones: string[];
  whatsapp_number: string | null;
  email: string | null;
  address: string | null;
  working_hours: string | null;
  map_url: string | null;
  social_links: { label: string; url: string }[];
  hero_headline: string;
  hero_description: string;
  hero_trust_items: string[];
  home_steps: TextBlock[];
  statistics: { value: string; label: string }[];
  testimonials: {
    quote: string;
    display_name: string;
    role: string;
    rating: number;
  }[];
  about_story: string;
  about_mission: string;
  about_values: TextBlock[];
  team: { display_name: string; role: string; description: string }[];
  credentials: string[];
  footer_text: string;
  disclaimer_text: string;
  default_title_template: string;
  default_meta_description: string;
  default_share_image: Image | null;
  page_seo: Record<FixedPage, Seo>;
  allow_indexing: boolean;
  sitemap_enabled: boolean;
  privacy_policy_version: number;
  updated_at: Timestamp;
};
export type InquiryType = "callback" | "service" | "general";
