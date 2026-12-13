import "server-only";

import { apiFetch } from "@/lib/api/client";
import type { Reservation } from "@/lib/api/types";
import { requireToken } from "@/lib/auth/session";

export async function getMyReservations() {
  return apiFetch<Reservation[]>("/me/reservations", {
    token: await requireToken(),
  });
}

export { splitByDate } from "./split";
