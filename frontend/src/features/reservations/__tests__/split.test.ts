import type { Reservation } from "@/lib/api/types";

import { splitByDate } from "../split";

const reservation = (id: string, startsAt: string): Reservation => ({
  id,
  reservedAt: "2026-01-01T00:00:00Z",
  session: {
    id: `s-${id}`,
    language: "en",
    startsAt,
    location: "Paris",
    capacity: 10,
    availableSeats: 5,
    isFull: false,
    bookedByMe: true,
  },
});

describe("splitByDate", () => {
  it("sorts upcoming soonest first and past latest first", () => {
    const now = new Date("2027-01-15T12:00:00Z");
    const { upcoming, past } = splitByDate(
      [
        reservation("far", "2027-03-01T09:00:00Z"),
        reservation("old", "2026-11-01T09:00:00Z"),
        reservation("soon", "2027-01-16T09:00:00Z"),
        reservation("recent", "2027-01-10T09:00:00Z"),
      ],
      now,
    );

    expect(upcoming.map((r) => r.id)).toEqual(["soon", "far"]);
    expect(past.map((r) => r.id)).toEqual(["recent", "old"]);
  });
});
