import "server-only";

import { unstable_rethrow } from "next/navigation";

import { ApiError, ApiUnavailableError } from "@/lib/api/errors";
import { clearToken } from "@/lib/auth/cookie";

import type { ActionFailure } from "./result";

/**
 * Maps any failure of a Server Action to a serializable result.
 * Framework control flow (redirect, notFound…) is re-thrown untouched.
 */
export async function toActionError(error: unknown): Promise<ActionFailure> {
  unstable_rethrow(error);

  if (error instanceof ApiError) {
    if (error.code === "unauthorized") {
      await clearToken();
    }
    const fields = error.problem.violations?.map((v) => v.field);
    return { ok: false, code: error.code, ...(fields?.length ? { fields } : {}) };
  }
  if (error instanceof ApiUnavailableError) {
    return { ok: false, code: "unavailable" };
  }

  console.error("[server action]", error);
  return { ok: false, code: "unknown" };
}
