export type AdminUser = { id: number; name: string; email: string };

export type InquiryStatus =
  | "new"
  | "contacted"
  | "in_progress"
  | "completed"
  | "closed";

export type InquirySummary = {
  id: number;
  type: "service" | "callback" | "general";
  full_name: string;
  mobile: string;
  service_id: number | null;
  service_name: string | null;
  status: InquiryStatus;
  created_at: string;
};

export type Dashboard = {
  new_inquiries: number;
  total_inquiries: number;
  active_services: number;
  published_blogs: number;
  latest_inquiries: InquirySummary[];
};

// ---- Phase 10: management modules -------------------------------------

export type Meta = {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
};
export type Paginated<T> = { data: T[]; meta: Meta };

export type ImageRef = {
  id: number;
  url: string;
  alt_text: string;
  width: number;
  height: number;
};
export type MediaItem = ImageRef & {
  mime_type: string;
  size_bytes: number;
  created_at: string;
  updated_at: string;
};

export type CategoryRef = { id: number; name: string; slug: string; path: string };

export type AdminCategory = {
  id: number;
  name: string;
  slug: string;
  path: string;
  description: string;
  icon_key: string | null;
  image: ImageRef | null;
  image_id: number | null;
  sort_order: number;
  is_active: boolean;
  is_featured: boolean;
  seo_title: string | null;
  seo_description: string | null;
  services_count: number | null;
  created_at: string;
  updated_at: string;
};

export type PriceType = "fixed" | "starting_from" | "contact_us";

export type AdminService = {
  id: number;
  category_id: number;
  category: CategoryRef | null;
  name: string;
  slug: string;
  path: string;
  short_description: string;
  icon_key: string | null;
  price_type: PriceType;
  price_amount: string | null;
  price_unit: string | null;
  price_note: string | null;
  turnaround: string | null;
  sort_order: number;
  is_active: boolean;
  is_featured: boolean;
  is_public: boolean;
  seo_title: string | null;
  seo_description: string | null;
  created_at: string;
  updated_at: string;
};
export type ServiceStepItem = {
  id?: number;
  title: string;
  description: string | null;
  sort_order: number;
};
export type ServiceDocumentItem = {
  id?: number;
  name: string;
  note: string | null;
  group_name: string | null;
  sort_order: number;
};
export type RelatedServiceItem = {
  service_id: number;
  name?: string;
  sort_order: number;
  is_public?: boolean;
};
export type AdminServiceDetail = AdminService & {
  description: string;
  steps: ServiceStepItem[];
  required_documents: ServiceDocumentItem[];
  related_services: RelatedServiceItem[];
  faqs: AdminFaq[];
};

export type AdminFaq = {
  id: number;
  question: string;
  answer: string;
  category_id: number | null;
  service_id: number | null;
  category: CategoryRef | null;
  service_name: string | null;
  sort_order: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
};

export type AdminBlog = {
  id: number;
  title: string;
  slug: string;
  path: string;
  excerpt: string;
  author_name: string;
  featured_image: ImageRef | null;
  featured_image_id: number | null;
  status: "draft" | "published";
  is_public: boolean;
  published_at: string | null;
  seo_title: string | null;
  seo_description: string | null;
  created_at: string;
  updated_at: string;
  content?: string;
  related_services?: RelatedServiceItem[];
};

export type AdminLegalPage = {
  id: number;
  slug: string;
  title: string;
  content: string;
  path: string;
  version: number;
  seo_title: string | null;
  seo_description: string | null;
  updated_at: string;
};

export type InquiryDetail = InquirySummary & {
  email: string | null;
  city: string | null;
  message: string | null;
  source_path: string;
  consent_at: string;
  privacy_policy_version: number;
  status_changed_at: string;
  updated_at: string;
};
export type InquiryNote = {
  id: number;
  body: string;
  author: { id: number | null; name: string };
  created_at: string;
};

export type SettingsData = {
  site_name: string;
  tagline: string;
  logo_id: number | null;
  favicon_id: number | null;
  default_share_image_id: number | null;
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
  home_steps: { title: string; description: string }[];
  statistics: { value: string; label: string }[];
  testimonials: { quote: string; display_name: string; role: string; rating: number }[];
  about_story: string;
  about_mission: string;
  about_values: { title: string; description: string }[];
  team: { display_name: string; role: string; description: string }[];
  credentials: string[];
  footer_text: string;
  disclaimer_text: string;
  default_title_template: string;
  default_meta_description: string;
  page_seo: Record<string, { title: string | null; description: string | null }>;
  allow_indexing: boolean;
  effective_allow_indexing: boolean;
  sitemap_enabled: boolean;
};
