import type { ReactNode } from "react";

const paths: Record<string, ReactNode> = {
  receipt: (
    <>
      <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" />
      <path d="M9 8h6M9 12h6M9 16h3" />
    </>
  ),
  chart: (
    <>
      <path d="M4 4v16h16M8 16v-4m4 4V8m4 8v-6" />
      <path d="m7 8 4-4 5 2 4-3" />
    </>
  ),
  edit: (
    <>
      <path d="M11 5H5v14h14v-6M13 7l4-4 4 4-4 4-5 1 1-5Z" />
    </>
  ),
  factory: (
    <>
      <path d="M3 21V10l6 3V9l6 4V5h4l2 16H3Z" />
      <path d="M7 17h2m3 0h2m3 0h2" />
    </>
  ),
  food: (
    <>
      <path d="M5 3v7a3 3 0 0 0 6 0V3M8 3v18M17 3v18m0-18c-3 4-4 7-4 10h4" />
    </>
  ),
  shop: (
    <>
      <path d="M3 11v10h18V11M2 10l3-6h14l3 6M2 10c0 4 5 4 5 0 0 4 5 4 5 0 0 4 5 4 5 0 0 4 5 4 5 0M9 21v-6h6v6" />
    </>
  ),
  briefcase: (
    <>
      <rect x="3" y="7" width="18" height="14" rx="2" />
      <path d="M8 7V4h8v3M3 13h18M10 13v2h4v-2" />
    </>
  ),
  id: (
    <>
      <rect x="3" y="5" width="18" height="14" rx="2" />
      <circle cx="8" cy="11" r="2" />
      <path d="M5 16c1-3 5-3 6 0m3-6h4m-4 4h4" />
    </>
  ),
  card: (
    <>
      <rect x="3" y="5" width="18" height="14" rx="2" />
      <path d="M3 10h18M6 15h4m3 0h5" />
    </>
  ),
  vote: (
    <>
      <path d="m6 3 12 8-4 6-12-8 4-6ZM5 15l-2 5h18l-2-8h-3" />
      <path d="m7 8 2 3 5-2" />
    </>
  ),
  basket: (
    <>
      <path d="M3 10h18l-2 10H5L3 10Zm3 0 4-7m8 7-4-7M9 13l1 4m5-4-1 4" />
    </>
  ),
  train: (
    <>
      <rect x="5" y="3" width="14" height="15" rx="4" />
      <path d="M5 10h14M9 3V1m6 2V1M8 18l-3 4m11-4 3 4M8 14h1m6 0h1" />
    </>
  ),
  file: (
    <>
      <path d="M5 3h9l5 5v13H5V3Zm9 0v5h5M8 13h8m-8 4h8" />
    </>
  ),
  phone: (
    <path d="M6 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4c-1 2-4 2-6 1C9 18 3 12 3 6c0-2 1-3 3-3Z" />
  ),
  message: (
    <>
      <path d="M20 11a8 8 0 0 1-8 8 9 9 0 0 1-4-1l-5 2 2-5a8 8 0 1 1 15-4Z" />
      <path d="M8 11h.01M12 11h.01M16 11h.01" strokeWidth="3" />
    </>
  ),
  check: <path d="m5 12 4 4L19 6" />,
  arrow: <path d="M4 12h15m-6-6 6 6-6 6" />,
  chevron: <path d="m9 6 6 6-6 6" />,
  down: <path d="m6 9 6 6 6-6" />,
  mail: (
    <>
      <rect x="3" y="5" width="18" height="14" rx="2" />
      <path d="m3 6 9 7 9-7" />
    </>
  ),
  pin: (
    <>
      <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z" />
      <circle cx="12" cy="10" r="2.5" />
    </>
  ),
  clock: (
    <>
      <circle cx="12" cy="12" r="9" />
      <path d="M12 7v5l3 2" />
    </>
  ),
  menu: <path d="M3 6h18M3 12h18M3 18h18" />,
  close: <path d="m6 6 12 12M18 6 6 18" />,
  search: (
    <>
      <circle cx="10" cy="10" r="6" />
      <path d="m15 15 5 5" />
    </>
  ),
  shield: (
    <>
      <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z" />
      <path d="m8 12 3 3 5-6" />
    </>
  ),
  book: (
    <>
      <path d="M3 5c4-2 7-1 9 1 2-2 5-3 9-1v15c-4-2-7-1-9 1-2-2-5-3-9-1V5Zm9 1v15" />
    </>
  ),
  people: (
    <>
      <circle cx="9" cy="8" r="3" />
      <path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 4v2" />
    </>
  ),
  star: <path d="m12 3 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1 3-6Z" />,
};

export function Icon({
  name,
  size = 22,
  className = "",
}: {
  name: string;
  size?: number;
  className?: string;
}) {
  return (
    <svg
      className={className}
      aria-hidden="true"
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      {paths[name] ?? paths.file}
    </svg>
  );
}
