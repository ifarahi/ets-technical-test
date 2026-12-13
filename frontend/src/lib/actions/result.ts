import type { ErrorCode } from "@/lib/api/errors";

export type ActionFailure = {
  ok: false;
  code: ErrorCode;
  /** Fields the API rejected, to highlight them in the form. */
  fields?: string[];
};

/**
 * What every Server Action returns. Only codes cross the wire: the client
 * translates them, so actions stay locale-agnostic and never leak API details.
 */
export type ActionResult<T = undefined> = { ok: true; data: T } | ActionFailure;
