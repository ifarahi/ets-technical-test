import createIntlMiddleware from "next-intl/middleware";
import { type NextRequest, NextResponse } from "next/server";

import { routing } from "@/i18n/routing";
import { SESSION_COOKIE } from "@/lib/auth/cookie-name";
import { isTokenExpired } from "@/lib/auth/jwt";

const intl = createIntlMiddleware(routing);

const PUBLIC_PATHS = ["/login", "/register"];
const HOME = "/reservations";

/** "/en/sessions" → { locale: "en", path: "/sessions" } */
function splitLocale(pathname: string) {
  const [, first = "", ...rest] = pathname.split("/");
  if ((routing.locales as readonly string[]).includes(first)) {
    return { prefix: `/${first}`, path: `/${rest.join("/")}` };
  }
  return { prefix: "", path: pathname };
}

/**
 * Optimistic route protection + locale routing.
 *
 * This only reads the cookie (no network call): the real authorization check
 * happens in the Data Access Layer and in the API itself.
 */
export default function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  const { prefix, path } = splitLocale(pathname);

  const token = request.cookies.get(SESSION_COOKIE)?.value;
  const expired = request.nextUrl.searchParams.has("expired");
  const authenticated = Boolean(token) && !expired && !isTokenExpired(token!);
  const isPublic = PUBLIC_PATHS.some((p) => path === p || path.startsWith(`${p}/`));

  let response: NextResponse;

  if (!authenticated && !isPublic) {
    const url = new URL(`${prefix}/login`, request.url);
    if (path !== "/" && path !== HOME) url.searchParams.set("from", path + search);
    response = NextResponse.redirect(url);
  } else if (authenticated && (isPublic || path === "/")) {
    response = NextResponse.redirect(new URL(`${prefix}${HOME}`, request.url));
  } else {
    response = intl(request);
  }

  if (token && !authenticated) {
    response.cookies.delete(SESSION_COOKIE);
  }
  return response;
}

export const config = {
  // Everything except API routes, Next internals and files with an extension.
  matcher: "/((?!api|_next|_vercel|.*\\..*).*)",
};
