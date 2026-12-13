"use client";

import { useTranslations } from "next-intl";

import { Link, usePathname } from "@/i18n/navigation";
import { cn } from "@/lib/utils";

import { NAV_ITEMS } from "./nav-items";

function useIsActive() {
  const pathname = usePathname();
  return (href: string) => pathname === href || pathname.startsWith(`${href}/`);
}

/** Desktop navigation, in the header. */
export function MainNav() {
  const t = useTranslations("Nav");
  const isActive = useIsActive();

  return (
    <nav aria-label={t("label")} className="hidden self-stretch md:block">
      <ul className="flex h-full items-stretch gap-6">
        {NAV_ITEMS.map(({ href, key, icon: Icon }) => {
          const active = isActive(href);
          return (
            <li key={href}>
              <Link
                href={href}
                aria-current={active ? "page" : undefined}
                className={cn(
                  "flex h-full items-center gap-2 border-b-[3px] border-transparent pt-[3px] text-sm font-semibold text-muted-foreground transition-colors hover:text-primary",
                  active && "border-cta text-primary",
                )}
              >
                <Icon className="size-4" aria-hidden />
                {t(key)}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}

/** Mobile navigation: a thumb-friendly bottom tab bar. */
export function MobileNav() {
  const t = useTranslations("Nav");
  const isActive = useIsActive();

  return (
    <nav
      aria-label={t("label")}
      className="pb-safe fixed inset-x-0 bottom-0 z-40 border-t bg-card md:hidden"
    >
      <ul className="mx-auto grid max-w-md grid-cols-3">
        {NAV_ITEMS.map(({ href, key, icon: Icon }) => {
          const active = isActive(href);
          return (
            <li key={href}>
              <Link
                href={href}
                aria-current={active ? "page" : undefined}
                className={cn(
                  "flex flex-col items-center gap-1 py-2.5 text-[11px] font-medium text-muted-foreground transition-colors",
                  active && "text-primary",
                )}
              >
                <span
                  className={cn(
                    "grid h-7 w-14 place-items-center rounded-full transition-colors",
                    active && "bg-primary/12",
                  )}
                >
                  <Icon className="size-5" aria-hidden />
                </span>
                {t(key)}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
