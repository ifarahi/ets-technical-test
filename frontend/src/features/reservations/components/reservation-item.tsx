"use client";

import { Clock, MapPin } from "lucide-react";
import { useFormatter, useLocale, useTranslations } from "next-intl";

import { LanguageBadge } from "@/components/language-badge";
import { SessionDateTile, useSessionDateLabels } from "@/features/sessions/components/session-date";
import type { Reservation } from "@/lib/api/types";
import { languageName } from "@/lib/format";
import { cn } from "@/lib/utils";

import { CancelReservationButton } from "./cancel-reservation-button";

export function ReservationItem({
  reservation,
  past = false,
}: {
  reservation: Reservation;
  past?: boolean;
}) {
  const t = useTranslations("Reservations");
  const format = useFormatter();
  const locale = useLocale();
  const { session } = reservation;
  const language = languageName(session.language, locale);
  const { day, time } = useSessionDateLabels(session.startsAt);

  return (
    <article
      className={cn(
        "flex flex-col gap-4 rounded-2xl border bg-card p-4 transition-shadow hover:shadow-md sm:flex-row sm:items-center sm:p-5",
        past && "bg-card/60 opacity-80",
      )}
    >
      <div className="flex min-w-0 flex-1 items-start gap-4">
        <SessionDateTile startsAt={session.startsAt} />
        <div className="min-w-0 space-y-1.5">
          <h3 className="flex items-center gap-2 font-semibold">
            {language}
            <span className="font-mono text-xs text-muted-foreground uppercase">
              {session.language}
            </span>
          </h3>
          <p className="flex items-center gap-1.5 text-sm text-muted-foreground">
            <Clock className="size-3.5 shrink-0" aria-hidden />
            <span className="first-letter:uppercase">
              {day} · {time}
            </span>
          </p>
          <p className="flex items-start gap-1.5 text-sm text-muted-foreground">
            <MapPin className="mt-0.5 size-3.5 shrink-0" aria-hidden />
            <span className="line-clamp-2">{session.location}</span>
          </p>
        </div>
      </div>
      <div className="flex items-center justify-between gap-3 border-t pt-3 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
        <p className="text-xs text-muted-foreground">
          {t("reservedOn", {
            date: format.dateTime(new Date(reservation.reservedAt), { dateStyle: "medium" }),
          })}
        </p>
        {!past && (
          <CancelReservationButton
            reservationId={reservation.id}
            language={language}
            date={`${day}, ${time}`}
          />
        )}
      </div>
    </article>
  );
}

/** Highlighted card for the soonest upcoming session. */
export function NextSessionHero({
  reservation,
  daysLeft,
}: {
  reservation: Reservation;
  daysLeft: number;
}) {
  const t = useTranslations("Reservations");
  const locale = useLocale();
  const { session } = reservation;
  const { day, time } = useSessionDateLabels(session.startsAt);

  return (
    <section
      aria-label={t("nextSession")}
      className="relative overflow-hidden rounded-3xl bg-linear-to-br from-brand to-brand-2 p-6 text-white shadow-xl shadow-primary/20 sm:p-8"
    >
      <div
        aria-hidden
        className="absolute -top-16 -right-16 size-56 rounded-full bg-white/10 blur-2xl"
      />
      <div className="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
        <div className="space-y-3">
          <p className="text-sm font-medium tracking-wide text-white/75 uppercase">
            {t("nextSession")}
          </p>
          <div className="flex items-center gap-3">
            <LanguageBadge
              code={session.language}
              className="bg-white/15 text-white dark:bg-white/15 dark:text-white"
            />
            <h2 className="text-2xl font-semibold sm:text-3xl">
              {languageName(session.language, locale)}
            </h2>
          </div>
          <div className="space-y-1 text-white/85">
            <p className="flex items-center gap-2">
              <Clock className="size-4" aria-hidden />
              <span className="first-letter:uppercase">
                {day} · {time}
              </span>
            </p>
            <p className="flex items-center gap-2">
              <MapPin className="size-4" aria-hidden />
              {session.location}
            </p>
          </div>
        </div>
        <p className="w-fit rounded-full bg-white/15 px-4 py-2 text-sm font-semibold backdrop-blur">
          {t("countdown", { days: daysLeft })}
        </p>
      </div>
    </section>
  );
}
