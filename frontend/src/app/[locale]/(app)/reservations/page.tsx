import { CalendarPlus, History } from "lucide-react";
import type { Metadata } from "next";
import { useTranslations } from "next-intl";
import { getTranslations } from "next-intl/server";
import { Suspense } from "react";

import { PageHeader } from "@/components/layout/page-header";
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import {
  NextSessionHero,
  ReservationItem,
} from "@/features/reservations/components/reservation-item";
import { getMyReservations, splitByDate } from "@/features/reservations/queries";
import { Link } from "@/i18n/navigation";
import { daysUntil } from "@/lib/format";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("Reservations");
  return { title: t("metaTitle") };
}

export default function ReservationsPage() {
  const t = useTranslations("Reservations");

  return (
    <div className="space-y-8">
      <PageHeader
        title={t("title")}
        description={t("subtitle")}
        actions={
          <Button
            render={<Link href="/sessions" />}
            nativeButton={false}
            className="h-10 rounded-xl px-4"
          >
            <CalendarPlus data-icon="inline-start" />
            {t("browse")}
          </Button>
        }
      />
      <Suspense fallback={<ReservationsSkeleton />}>
        <ReservationList />
      </Suspense>
    </div>
  );
}

async function ReservationList() {
  const [reservations, t] = await Promise.all([
    getMyReservations(),
    getTranslations("Reservations"),
  ]);
  // Request time: the list is fetched per request anyway.
  const now = new Date();
  const { upcoming, past } = splitByDate(reservations, now);
  const next = upcoming[0];

  return (
    <div className="space-y-8">
      {next && (
        <div className="animate-fade-up">
          <NextSessionHero
            reservation={next}
            daysLeft={daysUntil(new Date(next.session.startsAt), now)}
          />
        </div>
      )}

      <Tabs defaultValue="upcoming" className="gap-5">
        <TabsList className="h-10 rounded-xl">
          <TabsTrigger value="upcoming" className="rounded-lg px-4">
            {t("upcoming")}
            <Count value={upcoming.length} />
          </TabsTrigger>
          <TabsTrigger value="past" className="rounded-lg px-4">
            {t("past")}
            <Count value={past.length} />
          </TabsTrigger>
        </TabsList>

        <TabsContent value="upcoming">
          {upcoming.length === 0 ? (
            <EmptyState
              icon={<CalendarPlus />}
              title={t("emptyUpcomingTitle")}
              description={t("emptyUpcomingDescription")}
              action={
                <Button render={<Link href="/sessions" />} nativeButton={false}>
                  {t("browse")}
                </Button>
              }
            />
          ) : (
            <ul className="space-y-3">
              {upcoming.map((reservation) => (
                <li key={reservation.id} className="animate-fade-up">
                  <ReservationItem reservation={reservation} />
                </li>
              ))}
            </ul>
          )}
        </TabsContent>

        <TabsContent value="past">
          {past.length === 0 ? (
            <EmptyState
              icon={<History />}
              title={t("emptyPastTitle")}
              description={t("emptyPastDescription")}
            />
          ) : (
            <ul className="space-y-3">
              {past.map((reservation) => (
                <li key={reservation.id}>
                  <ReservationItem reservation={reservation} past />
                </li>
              ))}
            </ul>
          )}
        </TabsContent>
      </Tabs>
    </div>
  );
}

function Count({ value }: { value: number }) {
  return (
    <span className="ml-1.5 rounded-full bg-muted px-1.5 text-[11px] text-muted-foreground tabular-nums">
      {value}
    </span>
  );
}

function EmptyState({
  icon,
  title,
  description,
  action,
}: {
  icon: React.ReactNode;
  title: string;
  description: string;
  action?: React.ReactNode;
}) {
  return (
    <Empty className="border border-dashed bg-card/50">
      <EmptyHeader>
        <EmptyMedia variant="icon">{icon}</EmptyMedia>
        <EmptyTitle>{title}</EmptyTitle>
        <EmptyDescription>{description}</EmptyDescription>
      </EmptyHeader>
      {action && <EmptyContent>{action}</EmptyContent>}
    </Empty>
  );
}

function ReservationsSkeleton() {
  return (
    <div className="space-y-8" aria-busy>
      <Skeleton className="h-48 w-full rounded-3xl" />
      <Skeleton className="h-10 w-56 rounded-xl" />
      <div className="space-y-3">
        {[0, 1, 2].map((i) => (
          <Skeleton key={i} className="h-28 w-full rounded-2xl" />
        ))}
      </div>
    </div>
  );
}
