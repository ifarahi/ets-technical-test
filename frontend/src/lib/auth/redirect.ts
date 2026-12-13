const DEFAULT_AFTER_LOGIN = "/reservations";

/**
 * Validates a post-login "from" path, to avoid open redirects
 * (//evil.com, https://evil.com, /\evil.com…).
 */
export function safeRedirectPath(value: unknown): string {
  if (typeof value !== "string" || !value.startsWith("/")) {
    return DEFAULT_AFTER_LOGIN;
  }
  if (value.startsWith("//") || value.includes("\\") || value.includes("://")) {
    return DEFAULT_AFTER_LOGIN;
  }
  return value;
}
