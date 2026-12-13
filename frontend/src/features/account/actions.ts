"use server";

import { revalidatePath } from "next/cache";

import { toActionError } from "@/lib/actions/handle";
import type { ActionResult } from "@/lib/actions/result";
import { apiFetch } from "@/lib/api/client";
import type { User } from "@/lib/api/types";
import { getToken } from "@/lib/auth/cookie";

import { profilePatchSchema } from "./schemas";

export async function updateProfile(
  patch: unknown,
): Promise<ActionResult<Pick<User, "name" | "email">>> {
  const input = profilePatchSchema.safeParse(patch);
  if (!input.success) return { ok: false, code: "validation_failed" };

  const token = await getToken();
  if (!token) return { ok: false, code: "unauthorized" };

  try {
    const user = await apiFetch<User>("/me", {
      method: "PATCH",
      token,
      body: input.data,
    });
    // The name is also shown in the header of every page.
    revalidatePath("/[locale]", "layout");
    // Constrain the return value to what the form needs.
    return { ok: true, data: { name: user.name, email: user.email } };
  } catch (error) {
    return toActionError(error);
  }
}
