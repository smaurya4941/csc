"use client";

import { useRouter } from "next/navigation";
import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import {
  AdminApiError,
  AdminNetworkError,
  adminRequest,
} from "@/lib/admin/api";
import type { AdminUser } from "@/lib/admin/types";

type State =
  | { status: "loading" }
  | { status: "authenticated"; user: AdminUser }
  | { status: "anonymous"; expired: boolean }
  | { status: "unavailable" };

type Session = {
  state: State;
  login(email: string, password: string): Promise<AdminUser>;
  logout(): Promise<void>;
  /** Call when any admin request returns 401: ends the local session. */
  expire(): void;
  refresh(): Promise<void>;
};

const SessionContext = createContext<Session | null>(null);

export function useAdminSession(): Session {
  const value = useContext(SessionContext);
  if (!value) throw new Error("useAdminSession needs <AdminSessionProvider>");
  return value;
}

export function AdminSessionProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<State>({ status: "loading" });

  const refresh = useCallback(async () => {
    try {
      const { data } = await adminRequest<{ data: AdminUser }>(
        "GET",
        "/admin/me",
      );
      setState({ status: "authenticated", user: data });
    } catch (error) {
      if (
        error instanceof AdminApiError &&
        (error.status === 401 || error.status === 403)
      ) {
        setState((current) => ({
          status: "anonymous",
          expired: current.status === "authenticated",
        }));
      } else {
        setState({ status: "unavailable" });
      }
    }
  }, []);

  useEffect(() => {
    // Initial session check (external system: the API session cookie).
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void refresh();
    // Re-verify when the tab regains focus so an expired session is noticed.
    const onVisible = () => {
      if (document.visibilityState === "visible") void refresh();
    };
    document.addEventListener("visibilitychange", onVisible);
    return () => document.removeEventListener("visibilitychange", onVisible);
  }, [refresh]);

  const value = useMemo<Session>(
    () => ({
      state,
      refresh,
      async login(email, password) {
        const { data } = await adminRequest<{ data: AdminUser }>(
          "POST",
          "/admin/login",
          { email, password },
        );
        setState({ status: "authenticated", user: data });
        return data;
      },
      async logout() {
        try {
          await adminRequest<null>("POST", "/admin/logout");
        } catch (error) {
          // Already signed out server-side counts as success.
          if (!(error instanceof AdminApiError && error.status === 401)) {
            if (error instanceof AdminNetworkError) throw error;
          }
        }
        setState({ status: "anonymous", expired: false });
      },
      expire() {
        setState({ status: "anonymous", expired: true });
      },
    }),
    [state, refresh],
  );

  return (
    <SessionContext.Provider value={value}>{children}</SessionContext.Provider>
  );
}

/** Redirects anonymous visitors to the login page. */
export function useRequireAdmin() {
  const session = useAdminSession();
  const router = useRouter();
  useEffect(() => {
    if (session.state.status === "anonymous") {
      router.replace(
        session.state.expired ? "/admin/login?expired=1" : "/admin/login",
      );
    }
  }, [session.state, router]);
  return session;
}
