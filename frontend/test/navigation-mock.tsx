import type { AnchorHTMLAttributes } from "react";

type Href = string | { pathname: string; query?: Record<string, string> };

export const routerMock = { push: jest.fn(), replace: jest.fn(), refresh: jest.fn() };

export function hrefToString(href: Href): string {
  if (typeof href === "string") return href;
  const query = new URLSearchParams(href.query ?? {}).toString();
  return query ? `${href.pathname}?${query}` : href.pathname;
}

/** Stand-in for the locale-aware `@/i18n/navigation` module. */
export const navigationMock = {
  Link: ({ href, ...props }: AnchorHTMLAttributes<HTMLAnchorElement> & { href: Href }) => (
    <a href={hrefToString(href)} {...props} />
  ),
  useRouter: () => routerMock,
  usePathname: () => "/sessions",
  redirect: jest.fn(),
};
