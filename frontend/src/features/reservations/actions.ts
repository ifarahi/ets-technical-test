"use server";

import { revalidatePath } from "next/cache";
import { z } from "zod";

import { toActionError } from "@/lib/actions/handle";
import type { ActionResult } from "@/lib/actions/result";
import { apiFetch } from "@/lib/api/client";
import { getToken } from "@/lib/auth/cookie";

const reservationIdSchema = z.string().regex(/^[0-9a-f]{24}$/);

export async function cancelReservation(reservationId: unknown): Promise<ActionResult> {
  const id = reservationIdSchema.safeParse(reservationId);
  if (!id.success) return { ok: false, code: "validation_failed" };

  const token = await getToken();
  if (!token) return { ok: false, code: "unauthorized" };

  try {
    // Ownership is enforced by the API (ReservationVoter), not trusted here.
    await apiFetch(`/reservations/${id.data}`, { method: "DELETE", token });
  } catch (error) {
    return toActionError(error);
  }

  revalidatePath("/[locale]", "layout");
  return { ok: true, data: undefined };
}
