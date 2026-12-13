import { SearchX } from "lucide-react";
import type { Metadata } from "next";
import { useTranslations } from "next-intl";
import { getTranslations } from "next-intl/server";
import { Suspense } from "react";

import { PageHeader } from "@/components/layout/page-header";
import { Pagination } from "@/components/pagination";
import { Button } from "@/components/ui/button";
import {
  Empty,
  EmptyContent,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from "@/components/ui/empty";
import { Skeleton } from "@/components/ui/skeleton";
import { LanguageFilter } from "@/features/sessions/components/language-filter";
import { SessionCard } from "@/features/sessions/components/session-card";
import { SessionGridSkeleton } from "@/features/sessions/components/session-grid-skeleton";
import { getSessions, parseSessionFilters } from "@/features/sessions/queries";
import { Link } from "@/i18n/navigation";

type Props = PageProps<"/[locale]/sessions">;

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("Sessions");
  return { title: t("metaTitle") };
}

export default function SessionsPage({ searchParams }: Props) {
  const t = useTranslations("Sessions");

  return (
    <div className="space-y-8">
      <PageHeader
        title={t("title")}
        description={t("subtitle")}
        actions={
          <Suspense fallback={<Skeleton className="h-10 w-52 rounded-xl" />}>
            <Filter searchParams={searchParams} />
          </Suspense>
        }
      />
      <Suspense fallback={<SessionGridSkeleton />}>
        <SessionResults searchParams={searchParams} />
      </Suspense>
    </div>
  );
}

async function Filter({ searchParams }: Pick<Props, "searchParams">) {
  const { language } = parseSessionFilters(await searchParams);
  return <LanguageFilter value={language} />;
}

async function SessionResults({ searchParams }: Pick<Props, "searchParams">) {
  const filters = parseSessionFilters(await searchParams);
  const [{ items, pagination }, t] = await Promise.all([
    getSessions(filters),
    getTranslations("Sessions"),
  ]);

  if (items.length === 0) {
    return (
      <Empty className="border border-dashed bg-card/50">
        <EmptyHeader>
          <EmptyMedia variant="icon">
            <SearchX />
          </EmptyMedia>
          <EmptyTitle>{t("emptyTitle")}</EmptyTitle>
          <EmptyDescription>{t("emptyDescription")}</EmptyDescription>
        </EmptyHeader>
        {filters.language && (
          <EmptyContent>
            <Button variant="outline" render={<Link href="/sessions" />} nativeButton={false}>
              {t("clearFilter")}
            </Button>
          </EmptyContent>
        )}
      </Empty>
    );
  }

  return (
    <div className="space-y-8">
      <p className="text-sm text-muted-foreground" aria-live="polite">
        {t("results", { count: pagination.totalItems })}
      </p>
      <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((session, index) => (
          <li
            key={session.id}
            className="min-w-0 animate-fade-up"
            style={{ animationDelay: `${Math.min(index, 8) * 40}ms` }}
          >
            <SessionCard session={session} />
          </li>
        ))}
      </ul>
      <Pagination
        pathname="/sessions"
        page={pagination.page}
        totalPages={pagination.totalPages}
        query={{ language: filters.language }}
      />
    </div>
  );
}
