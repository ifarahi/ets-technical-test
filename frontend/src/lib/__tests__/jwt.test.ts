import { isTokenExpired } from "@/lib/auth/jwt";

const tokenWith = (payload: object) =>
  `header.${Buffer.from(JSON.stringify(payload)).toString("base64url")}.signature`;

describe("isTokenExpired", () => {
  const now = Date.UTC(2027, 0, 1);

  it("accepts a token that expires later", () => {
    expect(isTokenExpired(tokenWith({ exp: now / 1000 + 60 }), now)).toBe(false);
  });

  it("rejects an expired token", () => {
    expect(isTokenExpired(tokenWith({ exp: now / 1000 - 1 }), now)).toBe(true);
  });

  it.each(["", "not-a-jwt", "a.%%%.c", tokenWith({ sub: "x" })])(
    "treats a malformed token (%s) as expired",
    (token) => {
      expect(isTokenExpired(token, now)).toBe(true);
    },
  );
});
