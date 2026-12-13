import { safeRedirectPath } from "@/lib/auth/redirect";

describe("safeRedirectPath", () => {
  it.each(["/sessions", "/sessions?page=2&language=en", "/account"])("keeps %s", (path) => {
    expect(safeRedirectPath(path)).toBe(path);
  });

  it.each([
    undefined,
    42,
    "",
    "sessions",
    "//evil.example",
    "/\\evil.example",
    "https://evil.example",
    "/redirect?to=https://evil.example",
  ])("falls back to the reservations page for %p", (value) => {
    expect(safeRedirectPath(value)).toBe("/reservations");
  });
});
