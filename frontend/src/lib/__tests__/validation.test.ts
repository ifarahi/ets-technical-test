import { loginSchema, registerSchema } from "@/features/auth/schemas";
import { profilePatchSchema } from "@/features/account/schemas";

const firstMessage = (result: { success: boolean; error?: { issues: { message: string }[] } }) =>
  result.error?.issues[0]?.message;

describe("registerSchema", () => {
  const valid = { name: "Jane Doe", email: "jane@example.com", password: "Str0ng#Passw0rd" };

  it("accepts and trims a valid payload", () => {
    const result = registerSchema.safeParse({ ...valid, email: "  jane@example.com " });
    expect(result.success && result.data.email).toBe("jane@example.com");
  });

  it.each([
    [{ name: "" }, "nameRequired"],
    [{ name: "J" }, "nameLength"],
    [{ email: "" }, "emailRequired"],
    [{ email: "jane@" }, "emailInvalid"],
    [{ password: "" }, "passwordRequired"],
    [{ password: "short" }, "passwordLength"],
  ])("rejects %o with %s", (override, key) => {
    expect(firstMessage(registerSchema.safeParse({ ...valid, ...override }))).toBe(key);
  });
});

describe("loginSchema", () => {
  it("does not apply strength rules on sign-in", () => {
    expect(loginSchema.safeParse({ email: "a@b.co", password: "x" }).success).toBe(true);
  });
});

describe("profilePatchSchema", () => {
  it("accepts a partial update", () => {
    expect(profilePatchSchema.safeParse({ name: "New Name" }).success).toBe(true);
  });

  it("rejects an empty patch", () => {
    expect(profilePatchSchema.safeParse({}).success).toBe(false);
  });
});
