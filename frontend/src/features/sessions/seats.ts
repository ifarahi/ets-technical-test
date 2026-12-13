import type { TestSession } from "@/lib/api/types";

export type SeatLevel = "booked" | "full" | "low" | "open";

/** Below this share of free seats, availability is highlighted as scarce. */
const LOW_RATIO = 0.25;

export function seatLevel(
  session: Pick<TestSession, "bookedByMe" | "isFull" | "availableSeats" | "capacity">,
): SeatLevel {
  if (session.bookedByMe) return "booked";
  if (session.isFull || session.availableSeats <= 0) return "full";
  if (session.availableSeats <= 3 || session.availableSeats / session.capacity <= LOW_RATIO) {
    return "low";
  }
  return "open";
}

/** Share of seats already taken, 0–100. */
export function fillRate({
  capacity,
  availableSeats,
}: Pick<TestSession, "capacity" | "availableSeats">): number {
  if (capacity <= 0) return 100;
  return Math.round(((capacity - availableSeats) / capacity) * 100);
}
