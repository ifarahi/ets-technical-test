"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import { useTranslations } from "next-intl";
import { useLinkStatus } from "next/link";

import { buttonVariants } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { Link } from "@/i18n/navigation";
import { cn } from "@/lib/utils";

import { paginationRange } from "./pagination-range";

type PaginationProps = {
  page: number;
  totalPages: number;
  pathname: "/sessions";
  /** Other query params to keep (e.g. the active filter). */
  query?: Record<string, string | undefined>;
};

/**
 * Link-based pagination: every page has a real URL (shareable, crawlable,
 * works without JavaScript) and is prefetched.
 */
export function Pagination({ page, totalPages, pathname, query = {} }: PaginationProps) {
  const t = useTranslations("Pagination");
  if (totalPages <= 1) return null;

  const href = (target: number) => ({
    pathname,
    query: Object.fromEntries(
      Object.entries({ ...query, page: target > 1 ? String(target) : undefined }).filter(
        ([, v]) => v !== undefined,
      ),
    ) as Record<string, string>,
  });

  const edge = cn(buttonVariants({ variant: "outline", size: "default" }), "h-9 rounded-xl px-3");

  return (
    <nav aria-label={t("label")} className="flex flex-col items-center gap-3">
      <ul className="flex items-center gap-1.5">
        <li>
          {page > 1 ? (
            <Link href={href(page - 1)} className={edge} rel="prev">
              <ChevronLeft data-icon="inline-start" />
              <span className="hidden sm:inline">{t("previous")}</span>
              <span className="sr-only sm:hidden">{t("previous")}</span>
            </Link>
          ) : (
            <span className={cn(edge, "pointer-events-none opacity-40")} aria-disabled>
              <ChevronLeft data-icon="inline-start" />
              <span className="hidden sm:inline">{t("previous")}</span>
            </span>
          )}
        </li>

        {paginationRange(page, totalPages).map((item) =>
          typeof item === "number" ? (
            <li key={item} className={cn(item !== page && "hidden sm:block")}>
              <Link
                href={href(item)}
                aria-label={t("goTo", { page: item })}
                aria-current={item === page ? "page" : undefined}
                className={cn(
                  buttonVariants({ variant: item === page ? "default" : "ghost" }),
                  "size-9 rounded-xl tabular-nums",
                )}
              >
                <PageNumber value={item} />
              </Link>
            </li>
          ) : (
            <li key={item} aria-hidden className="hidden px-1 text-muted-foreground sm:block">
              …
            </li>
          ),
        )}

        <li>
          {page < totalPages ? (
            <Link href={href(page + 1)} className={edge} rel="next">
              <span className="hidden sm:inline">{t("next")}</span>
              <span className="sr-only sm:hidden">{t("next")}</span>
              <ChevronRight data-icon="inline-end" />
            </Link>
          ) : (
            <span className={cn(edge, "pointer-events-none opacity-40")} aria-disabled>
              <span className="hidden sm:inline">{t("next")}</span>
              <ChevronRight data-icon="inline-end" />
            </span>
          )}
        </li>
      </ul>
      <p className="text-xs text-muted-foreground tabular-nums">
        {t("page", { page, total: totalPages })}
      </p>
    </nav>
  );
}

/** Shows a spinner on the clicked page while it loads. */
function PageNumber({ value }: { value: number }) {
  const { pending } = useLinkStatus();
  return pending ? <Spinner aria-hidden /> : <>{value}</>;
}
