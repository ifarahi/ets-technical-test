/** @jest-environment node */
import { apiFetch } from "@/lib/api/client";
import { ApiError, ApiUnavailableError } from "@/lib/api/errors";

jest.mock("next/headers", () => ({
  headers: async () => new Headers({ "x-forwarded-for": "203.0.113.7, 10.0.0.2" }),
}));

const fetchMock = jest.fn();
global.fetch = fetchMock;

const json = (status: number, body: unknown) =>
  new Response(body === undefined ? null : JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json" },
  });

describe("apiFetch", () => {
  beforeEach(() => fetchMock.mockReset());

  it("sends the bearer token, JSON body and query string", async () => {
    fetchMock.mockResolvedValue(json(200, { ok: true }));

    await apiFetch("/sessions", {
      method: "POST",
      token: "jwt",
      body: { a: 1 },
      query: { page: 2, language: undefined, limit: 9 },
    });

    const [url, init] = fetchMock.mock.calls[0] as [URL, RequestInit];
    expect(url.pathname).toBe("/api/sessions");
    expect(url.search).toBe("?page=2&limit=9");
    expect(new Headers(init.headers).get("Authorization")).toBe("Bearer jwt");
    expect(new Headers(init.headers).get("X-Forwarded-For")).toBe("203.0.113.7");
    expect(init.body).toBe('{"a":1}');
    expect(init.cache).toBe("no-store");
  });

  it("returns undefined for 204 No Content", async () => {
    fetchMock.mockResolvedValue(new Response(null, { status: 204 }));
    await expect(apiFetch("/reservations/x", { method: "DELETE" })).resolves.toBeUndefined();
  });

  it("throws an ApiError carrying the problem code", async () => {
    fetchMock.mockResolvedValue(json(409, { status: 409, code: "session_full" }));
    await expect(apiFetch("/reservations")).rejects.toMatchObject({ code: "session_full" });
    fetchMock.mockResolvedValue(json(409, { status: 409, code: "session_full" }));
    await expect(apiFetch("/reservations")).rejects.toBeInstanceOf(ApiError);
  });

  it("wraps network failures", async () => {
    fetchMock.mockRejectedValue(new TypeError("fetch failed"));
    await expect(apiFetch("/health")).rejects.toBeInstanceOf(ApiUnavailableError);
  });
});
