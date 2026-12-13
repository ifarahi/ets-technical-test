import type { Problem } from "./types";

/** Error codes the UI knows how to translate (see messages/*.json → Errors). */
export const KNOWN_ERROR_CODES = [
  "invalid_credentials",
  "email_already_used",
  "session_full",
  "session_already_booked",
  "session_not_bookable",
  "reservation_not_cancellable",
  "not_found",
  "too_many_requests",
  "validation_failed",
  "unauthorized",
  "access_denied",
  "unavailable",
  "unknown",
] as const;

export type ErrorCode = (typeof KNOWN_ERROR_CODES)[number];

/** The API answers with codes that all mean "you need to sign in again". */
const AUTH_CODES = new Set(["unauthorized", "token_missing", "token_invalid", "token_expired"]);

export class ApiError extends Error {
  readonly status: number;
  readonly problem: Problem;

  constructor(problem: Problem) {
    super(problem.detail ?? problem.title ?? `HTTP ${problem.status}`);
    this.name = "ApiError";
    this.status = problem.status;
    this.problem = problem;
  }

  /** Narrows the API code to one the UI can display. */
  get code(): ErrorCode {
    return toErrorCode(this.problem);
  }

  get isUnauthorized(): boolean {
    return this.status === 401;
  }
}

/** Thrown when the API cannot be reached at all (network, DNS, timeout). */
export class ApiUnavailableError extends Error {
  constructor(cause: unknown) {
    super("The API is unreachable.", { cause });
    this.name = "ApiUnavailableError";
  }
}

export function toErrorCode(problem: Pick<Problem, "code" | "status">): ErrorCode {
  const code = problem.code ?? "";

  if (AUTH_CODES.has(code) || problem.status === 401) {
    // Bad credentials on the login form are a 401 as well, keep them apart.
    return code === "invalid_credentials" ? code : "unauthorized";
  }
  if ((KNOWN_ERROR_CODES as readonly string[]).includes(code)) {
    return code as ErrorCode;
  }
  if (problem.status === 404) return "not_found";
  if (problem.status === 403) return "access_denied";
  if (problem.status === 429) return "too_many_requests";
  if (problem.status === 422) return "validation_failed";
  if (problem.status >= 500) return "unavailable";

  return "unknown";
}

/** Turns any response body into a Problem, even if the server did not send one. */
export function toProblem(status: number, body: unknown): Problem {
  if (body && typeof body === "object" && "status" in body) {
    return { ...(body as Problem), status };
  }
  return { status, title: `HTTP ${status}` };
}
