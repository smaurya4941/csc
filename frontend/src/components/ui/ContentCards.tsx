import Link from "next/link";
import type {
  BlogSummary,
  Category,
  Faq,
  Price,
  ServiceSummary,
} from "@/types/content";
import { Icon } from "./Icon";

const tones = ["indigo", "orange", "teal", "green", "pink", "sky"];

export function IconTile({
  icon,
  index = 0,
}: {
  icon: string;
  index?: number;
}) {
  return (
    <span
      className={`icon-box icon-${tones[((index % tones.length) + tones.length) % tones.length]}`}
    >
      <Icon name={icon} size={25} />
    </span>
  );
}

export function PriceTag({ price }: { price: Price }) {
  if (price.type === "contact_us" || price.amount === null)
    return (
      <div className="price-tag">
        <strong>Contact us</strong>
      </div>
    );
  const amount = new Intl.NumberFormat("en-IN", {
    style: "currency",
    currency: "INR",
    maximumFractionDigits: 2,
    minimumFractionDigits: 0,
  }).format(Number(price.amount));
  return (
    <div className="price-tag">
      <strong>{amount}</strong>
      <span>
        {price.type === "starting_from" ? "starting from" : "fixed price"}
        {price.unit ? ` · ${price.unit}` : ""}
      </span>
    </div>
  );
}

export function ServiceCard({
  service,
  priced = true,
}: {
  service: ServiceSummary;
  priced?: boolean;
}) {
  return (
    <Link href={service.path} className="service-card hover-card">
      <div className="card-top">
        <IconTile icon={service.icon_key ?? "file"} index={service.id - 1} />
        <span className="card-arrow">
          <Icon name="arrow" size={20} />
        </span>
      </div>
      <h3>{service.name}</h3>
      <p>{service.short_description}</p>
      {priced ? (
        <div className="card-bottom">
          <PriceTag price={service.price} />
          <span className="card-link">
            Details <Icon name="chevron" size={15} />
          </span>
        </div>
      ) : (
        <span className="card-link mt-auto">
          View details <Icon name="arrow" size={17} />
        </span>
      )}
    </Link>
  );
}

export function CategoryCard({ category }: { category: Category }) {
  return (
    <Link href={category.path} className="category-card hover-card">
      <IconTile icon={category.icon_key ?? "file"} index={category.id - 1} />
      <div>
        <h3>{category.name}</h3>
        <p>{category.description}</p>
      </div>
      <Icon name="chevron" size={20} />
    </Link>
  );
}

export function BlogCard({
  blog,
  index = 0,
}: {
  blog: BlogSummary;
  index?: number;
}) {
  const date = new Intl.DateTimeFormat("en-IN", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "Asia/Kolkata",
  }).format(new Date(blog.published_at));
  return (
    <Link href={blog.path} className="blog-card hover-card">
      <div className={`blog-art blog-art-${index % 3}`}>
        <Icon name="book" size={54} />
        <span className="blog-art-lines" />
      </div>
      <div className="blog-card-body">
        <span className="small-text">
          {date} · {blog.author_name}
        </span>
        <h3>{blog.title}</h3>
        <p>{blog.excerpt}</p>
        <span className="card-link">
          Read article <Icon name="arrow" size={17} />
        </span>
      </div>
    </Link>
  );
}

export function Accordion({ faqs }: { faqs: Faq[] }) {
  return (
    <div className="accordion-list">
      {faqs.map((faq) => (
        <details className="accordion" key={faq.id}>
          <summary>
            {faq.question}
            <span className="accordion-toggle">
              <Icon name="down" size={18} />
            </span>
          </summary>
          <p>{faq.answer}</p>
        </details>
      ))}
    </div>
  );
}
