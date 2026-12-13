import "server-only";

import { headers as requestHeaders } from "next/headers";

import { ApiError, ApiUnavailableError, toProblem } from "./errors";

const API_URL = process.env.API_URL ?? "http://localhost:8000";
const TIMEOUT_MS = 10_000;

type RequestOptions = {
  method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
  /** JWT of the signed-in user, if any. */
  token?: string;
  body?: unknown;
  query?: Record<string, string | number | undefined>;
};

/**
 * Typed fetch wrapper for the Symfony API.
 *
 * Runs on the server only: the browser never talks to the API directly, so the
 * JWT never leaves the httpOnly cookie and no CORS round trip is needed.
 */
export async function apiFetch<T>(
  path: `/${string}`,
  { method = "GET", token, body, query }: RequestOptions = {},
): Promise<T> {
  const url = new URL(`/api${path}`, API_URL);
  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined && value !== "") {
      url.searchParams.set(key, String(value));
    }
  }

  const headers = new Headers({ Accept: "application/json" });
  if (body !== undefined) headers.set("Content-Type", "application/json");
  if (token) headers.set("Authorization", `Bearer ${token}`);
  // All API calls come from this server: forward the visitor's IP so per-IP
  // rate limits (login, registration) apply per visitor, not to the BFF.
  const ip = await clientIp();
  if (ip) headers.set("X-Forwarded-For", ip);

  let response: Response;
  try {
    response = await fetch(url, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      // User-specific data: never share it through the fetch cache.
      cache: "no-store",
      signal: AbortSignal.timeout(TIMEOUT_MS),
    });
  } catch (error) {
    throw new ApiUnavailableError(error);
  }

  if (response.status === 204) {
    return undefined as T;
  }

  const payload: unknown = await response.json().catch(() => null);

  if (!response.ok) {
    throw new ApiError(toProblem(response.status, payload));
  }

  return payload as T;
}

async function clientIp(): Promise<string | undefined> {
  try {
    const incoming = await requestHeaders();
    const forwarded = incoming.get("x-forwarded-for")?.split(",")[0]?.trim();
    return forwarded || incoming.get("x-real-ip") || undefined;
  } catch {
    // Outside a request (build time, tests): nothing to forward.
    return undefined;
  }
}
