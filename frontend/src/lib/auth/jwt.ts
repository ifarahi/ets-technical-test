/**
 * Reads the expiry of a JWT without verifying it.
 *
 * Only used for optimistic routing decisions in the proxy: the signature is
 * verified by the API on every call, which stays the single source of truth.
 */
export function isTokenExpired(token: string, now: number = Date.now()): boolean {
  const payload = token.split(".")[1];
  if (!payload) return true;

  try {
    const json = atob(payload.replace(/-/g, "+").replace(/_/g, "/"));
    const { exp } = JSON.parse(json) as { exp?: unknown };
    return typeof exp !== "number" || exp * 1000 <= now;
  } catch {
    return true;
  }
}
