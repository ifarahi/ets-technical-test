"use server";

import { revalidatePath } from "next/cache";
import { z } from "zod";

import { toActionError } from "@/lib/actions/handle";
import type { ActionResult } from "@/lib/actions/result";
import { apiFetch } from "@/lib/api/client";
import { getToken } from "@/lib/auth/cookie";

const sessionIdSchema = z.string().regex(/^[0-9a-f]{24}$/);

export async function bookSession(sessionId: unknown): Promise<ActionResult> {
  const id = sessionIdSchema.safeParse(sessionId);
  if (!id.success) return { ok: false, code: "validation_failed" };

  const token = await getToken();
  if (!token) return { ok: false, code: "unauthorized" };

  try {
    await apiFetch("/reservations", {
      method: "POST",
      token,
      body: { sessionId: id.data },
    });
  } catch (error) {
    return toActionError(error);
  }

  // Seats and "booked" flags changed on several pages.
  revalidatePath("/[locale]", "layout");
  return { ok: true, data: undefined };
}
