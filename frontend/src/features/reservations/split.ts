import type { Reservation } from "@/lib/api/types";

/** Splits reservations into upcoming (soonest first) and past (latest first). */
export function splitByDate(reservations: Reservation[], now: Date) {
  const upcoming: Reservation[] = [];
  const past: Reservation[] = [];

  for (const reservation of reservations) {
    const startsAt = new Date(reservation.session.startsAt);
    (startsAt > now ? upcoming : past).push(reservation);
  }

  const time = (r: Reservation) => new Date(r.session.startsAt).getTime();
  upcoming.sort((a, b) => time(a) - time(b));
  past.sort((a, b) => time(b) - time(a));

  return { upcoming, past };
}
