import "server-only";

import { getLocale } from "next-intl/server";
import { cache } from "react";

import { redirect } from "@/i18n/navigation";
import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import type { User } from "@/lib/api/types";

import { getToken } from "./cookie";

/**
 * Data Access Layer entry point: returns the signed-in user, or sends the
 * visitor to the login page. Deduplicated per request with React `cache`, so
 * layouts and pages can all call it for a single API round trip.
 */
export const requireUser = cache(async (): Promise<User> => {
  const token = await getToken();
  if (token) {
    try {
      return await apiFetch<User>("/me", { token });
    } catch (error) {
      if (!(error instanceof ApiError && error.isUnauthorized)) throw error;
    }
  }

  // The proxy deletes stale cookies on the way back to the login page.
  return redirect({ href: "/login?expired=1", locale: await getLocale() });
});

/** Token for authenticated API calls; redirects to login when missing. */
export async function requireToken(): Promise<string> {
  const token = await getToken();
  if (!token) {
    return redirect({ href: "/login", locale: await getLocale() });
  }
  return token;
}
