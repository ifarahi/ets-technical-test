"use client";

import { useFormatter } from "next-intl";

/** Calendar-like tile: month on top, day number below. */
export function SessionDateTile({ startsAt }: { startsAt: string }) {
  const format = useFormatter();
  const date = new Date(startsAt);

  return (
    <div className="flex w-14 shrink-0 flex-col items-center overflow-hidden rounded-xl border bg-background text-center shadow-xs">
      <span className="w-full bg-primary py-0.5 text-[10px] font-semibold tracking-wider text-primary-foreground uppercase">
        {format.dateTime(date, { month: "short" })}
      </span>
      <span className="py-1 text-xl leading-none font-semibold tabular-nums">
        {format.dateTime(date, { day: "numeric" })}
      </span>
    </div>
  );
}

export function useSessionDateLabels(startsAt: string) {
  const format = useFormatter();
  const date = new Date(startsAt);

  return {
    weekday: format.dateTime(date, { weekday: "long" }),
    day: format.dateTime(date, { weekday: "long", day: "numeric", month: "long", year: "numeric" }),
    time: format.dateTime(date, { hour: "2-digit", minute: "2-digit" }),
  };
}
