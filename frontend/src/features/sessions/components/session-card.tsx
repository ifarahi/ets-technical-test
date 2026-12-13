"use client";

import { CalendarCheck2, Check, Clock, MapPin } from "lucide-react";
import { useLocale, useTranslations } from "next-intl";
import { useState, useTransition } from "react";
import { toast } from "sonner";

import { LanguageBadge } from "@/components/language-badge";
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogMedia,
  AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Spinner } from "@/components/ui/spinner";
import { useActionFailure } from "@/hooks/use-action-feedback";
import type { TestSession } from "@/lib/api/types";
import { languageName } from "@/lib/format";
import { cn } from "@/lib/utils";

import { bookSession } from "../actions";
import { fillRate, seatLevel } from "../seats";
import { SessionDateTile, useSessionDateLabels } from "./session-date";

const BAR_COLORS = {
  booked: "bg-primary",
  full: "bg-muted-foreground/40",
  low: "bg-warning",
  open: "bg-success",
} as const;

export function SessionCard({ session }: { session: TestSession }) {
  const t = useTranslations("Sessions");
  const locale = useLocale();
  const onFailure = useActionFailure();
  const [open, setOpen] = useState(false);
  const [pending, startTransition] = useTransition();

  const level = seatLevel(session);
  const rate = fillRate(session);
  const language = languageName(session.language, locale);
  const { weekday, day, time } = useSessionDateLabels(session.startsAt);

  function confirm() {
    startTransition(async () => {
      const result = await bookSession(session.id);
      if (result.ok) {
        setOpen(false);
        toast.success(t("bookSuccess"));
      } else {
        setOpen(false);
        onFailure(result);
      }
    });
  }

  return (
    <Card
      className={cn(
        "group/session gap-0 p-0 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-primary/5",
        level === "booked" && "ring-2 ring-primary/40",
        level === "full" && "opacity-75",
      )}
    >
      <article
        aria-label={`${language}, ${day}, ${time}`}
        className="flex h-full flex-col gap-5 p-5"
      >
        <header className="flex items-start gap-3">
          <SessionDateTile startsAt={session.startsAt} />
          <div className="min-w-0 flex-1 space-y-1">
            <h3 className="truncate font-semibold">{language}</h3>
            <p className="flex items-center gap-1.5 text-sm text-muted-foreground">
              <Clock className="size-3.5 shrink-0" aria-hidden />
              <span className="truncate first-letter:uppercase">
                {weekday} · {time}
              </span>
            </p>
          </div>
          <LanguageBadge code={session.language} />
        </header>

        <p className="flex items-start gap-1.5 text-sm text-muted-foreground">
          <MapPin className="mt-0.5 size-3.5 shrink-0" aria-hidden />
          <span className="line-clamp-2">{session.location}</span>
        </p>

        <div className="mt-auto space-y-2">
          <div className="flex items-center justify-between text-xs">
            <SeatsBadge level={level} available={session.availableSeats} />
            <span className="text-muted-foreground tabular-nums">
              {t("capacity", {
                booked: session.capacity - session.availableSeats,
                capacity: session.capacity,
              })}
            </span>
          </div>
          <div
            role="meter"
            aria-label={t("seatsLeft", { count: session.availableSeats })}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={rate}
            className="h-1.5 overflow-hidden rounded-full bg-muted"
          >
            <div
              className={cn(
                "h-full rounded-full transition-[width] duration-700",
                BAR_COLORS[level],
              )}
              style={{ width: `${rate}%` }}
            />
          </div>
        </div>

        {level === "booked" ? (
          <Button variant="secondary" disabled className="h-10 w-full rounded-xl">
            <Check />
            {t("booked")}
          </Button>
        ) : (
          <Button
            className="h-10 w-full rounded-xl"
            disabled={level === "full"}
            onClick={() => setOpen(true)}
          >
            {level === "full" ? t("full") : t("book")}
          </Button>
        )}
      </article>

      <AlertDialog open={open} onOpenChange={(next) => !pending && setOpen(next)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogMedia className="bg-primary/10 text-primary">
              <CalendarCheck2 />
            </AlertDialogMedia>
            <AlertDialogTitle>{t("bookTitle")}</AlertDialogTitle>
            <AlertDialogDescription>
              {t("bookDescription", {
                language,
                date: `${day}, ${time}`,
                location: session.location,
              })}
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel disabled={pending}>{t("cancel")}</AlertDialogCancel>
            <Button onClick={confirm} disabled={pending} aria-busy={pending || undefined}>
              {pending && <Spinner data-icon="inline-start" aria-hidden />}
              {t("bookConfirm")}
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </Card>
  );
}

function SeatsBadge({
  level,
  available,
}: {
  level: ReturnType<typeof seatLevel>;
  available: number;
}) {
  const t = useTranslations("Sessions");

  if (level === "booked") {
    return (
      <Badge>
        <Check data-icon="inline-start" />
        {t("booked")}
      </Badge>
    );
  }
  const variant = level === "full" ? "secondary" : level === "low" ? "warning" : "success";
  return <Badge variant={variant}>{t("seatsLeft", { count: available })}</Badge>;
}
