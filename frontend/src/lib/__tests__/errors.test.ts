import { ApiError, toErrorCode, toProblem } from "@/lib/api/errors";

describe("toErrorCode", () => {
  it.each([
    [{ status: 409, code: "session_full" }, "session_full"],
    [{ status: 409, code: "session_already_booked" }, "session_already_booked"],
    [{ status: 401, code: "invalid_credentials" }, "invalid_credentials"],
    [{ status: 401, code: "token_expired" }, "unauthorized"],
    [{ status: 401 }, "unauthorized"],
    [{ status: 404 }, "not_found"],
    [{ status: 403, code: "something_new" }, "access_denied"],
    [{ status: 429 }, "too_many_requests"],
    [{ status: 422, code: "validation_failed" }, "validation_failed"],
    [{ status: 503 }, "unavailable"],
    [{ status: 418, code: "teapot" }, "unknown"],
  ] as const)("maps %o to %s", (problem, expected) => {
    expect(toErrorCode(problem)).toBe(expected);
  });
});

describe("toProblem", () => {
  it("keeps a problem+json body and trusts the HTTP status", () => {
    const problem = toProblem(409, { status: 500, code: "session_full", title: "Conflict" });
    expect(problem).toMatchObject({ status: 409, code: "session_full" });
  });

  it("builds a problem from an unexpected body", () => {
    expect(toProblem(502, "<html>Bad gateway</html>")).toEqual({ status: 502, title: "HTTP 502" });
  });
});

describe("ApiError", () => {
  it("exposes the UI error code and the 401 flag", () => {
    const error = new ApiError({ status: 401, code: "token_invalid" });
    expect(error.code).toBe("unauthorized");
    expect(error.isUnauthorized).toBe(true);
  });
});
