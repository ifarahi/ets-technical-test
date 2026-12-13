"use server";

import { z } from "zod";

import { redirect } from "@/i18n/navigation";
import { routing } from "@/i18n/routing";
import { toActionError } from "@/lib/actions/handle";
import type { ActionFailure } from "@/lib/actions/result";
import { apiFetch } from "@/lib/api/client";
import type { AuthResponse } from "@/lib/api/types";
import { clearToken, setToken } from "@/lib/auth/cookie";
import { safeRedirectPath } from "@/lib/auth/redirect";

import { loginSchema, registerSchema } from "./schemas";

const localeSchema = z.enum(routing.locales);

/**
 * Server Actions are public HTTP endpoints: every argument is re-validated
 * here, whatever the client-side form already checked.
 */
export async function login(
  input: unknown,
  locale: unknown,
  from?: unknown,
): Promise<ActionFailure> {
  const credentials = loginSchema.safeParse(input);
  const lang = localeSchema.safeParse(locale);
  if (!credentials.success || !lang.success) {
    return { ok: false, code: "validation_failed" };
  }

  try {
    const { token } = await apiFetch<AuthResponse>("/auth/login", {
      method: "POST",
      body: credentials.data,
    });
    await setToken(token);
  } catch (error) {
    return toActionError(error);
  }

  return redirect({ href: safeRedirectPath(from), locale: lang.data });
}

export async function register(input: unknown, locale: unknown): Promise<ActionFailure> {
  const account = registerSchema.safeParse(input);
  const lang = localeSchema.safeParse(locale);
  if (!account.success || !lang.success) {
    return { ok: false, code: "validation_failed" };
  }

  try {
    const { token } = await apiFetch<AuthResponse>("/auth/register", {
      method: "POST",
      body: account.data,
    });
    await setToken(token);
  } catch (error) {
    return toActionError(error);
  }

  return redirect({ href: "/sessions", locale: lang.data });
}

export async function logout(formData: FormData): Promise<void> {
  // JWTs are stateless: signing out means forgetting the token.
  await clearToken();
  const lang = localeSchema.safeParse(formData.get("locale"));
  redirect({ href: "/login", locale: lang.data ?? routing.defaultLocale });
}
