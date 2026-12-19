"use client";

import { useEffect, useState } from "react";
import { getHealth } from "@/lib/api";

type BackendState =
  | { kind: "checking" }
  | { kind: "connected"; message: string }
  | { kind: "unreachable"; reason: string };

/** Temporary development status panel. Reflects the real /api/health response. */
export default function DevStatus() {
  const [backend, setBackend] = useState<BackendState>({ kind: "checking" });

  useEffect(() => {
    let cancelled = false;

    getHealth()
      .then((data) => {
        if (cancelled) return;
        if (data.status === "ok") {
          setBackend({ kind: "connected", message: data.message });
        } else {
          setBackend({ kind: "unreachable", reason: "Unexpected response" });
        }
      })
      .catch((error: unknown) => {
        if (cancelled) return;
        setBackend({
          kind: "unreachable",
          reason: error instanceof Error ? error.message : "Unknown error",
        });
      });

    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <dl className="mt-6 space-y-2 text-lg">
      <div className="flex gap-2">
        <dt className="font-medium">Frontend:</dt>
        <dd>Running</dd>
      </div>
      <div className="flex gap-2">
        <dt className="font-medium">Backend API:</dt>
        <dd>
          {backend.kind === "checking" && "Checking…"}
          {backend.kind === "connected" && `Connected (${backend.message})`}
          {backend.kind === "unreachable" && `Not connected (${backend.reason})`}
        </dd>
      </div>
    </dl>
  );
}
