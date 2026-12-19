"use client";

import { LazyMotion, m, useReducedMotion } from "framer-motion";
import type { ReactNode } from "react";

// The lightweight `m` component plus an on-demand feature bundle keeps the
// animation engine out of the critical JavaScript (see motionFeatures.ts).
const loadFeatures = () => import("./motionFeatures").then((mod) => mod.default);

export function Reveal({
  children,
  className,
}: {
  children: ReactNode;
  className?: string;
}) {
  const reduced = useReducedMotion();
  return (
    <LazyMotion features={loadFeatures} strict>
      <m.div
        className={className}
        initial={reduced ? false : { opacity: 0.85, y: 16 }}
        whileInView={{ opacity: 1, y: 0 }}
        viewport={{ once: true, amount: 0.12 }}
        transition={{ duration: reduced ? 0 : 0.55 }}
      >
        {children}
      </m.div>
    </LazyMotion>
  );
}
