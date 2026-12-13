import "server-only";

import { cookies } from "next/headers";

import { SESSION_COOKIE } from "./cookie-name";

/** Must not outlive the JWT (backend JWT_TOKEN_TTL, 1 hour by default). */
const MAX_AGE_SECONDS = Number(process.env.SESSION_MAX_AGE ?? 3600);

export async function getToken(): Promise<string | undefined> {
  return (await cookies()).get(SESSION_COOKIE)?.value;
}

export async function setToken(token: string): Promise<void> {
  (await cookies()).set(SESSION_COOKIE, token, {
    httpOnly: true,
    // Secure by default in production. COOKIE_SECURE=false allows plain-HTTP
    // demos (Safari rejects Secure cookies on http://localhost).
    secure: (process.env.COOKIE_SECURE ?? String(process.env.NODE_ENV === "production")) === "true",
    sameSite: "lax",
    path: "/",
    maxAge: MAX_AGE_SECONDS,
  });
}

export async function clearToken(): Promise<void> {
  (await cookies()).delete(SESSION_COOKIE);
}
