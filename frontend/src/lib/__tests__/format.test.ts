import { daysUntil, initials, languageName } from "@/lib/format";

describe("initials", () => {
  it.each([
    ["Jane Doe", "JD"],
    ["  jane   van der doe ", "JD"],
    ["Cher", "C"],
    ["", ""],
  ])("%p → %p", (name, expected) => {
    expect(initials(name)).toBe(expected);
  });
});

describe("languageName", () => {
  it("is localized and capitalized", () => {
    expect(languageName("de", "fr")).toBe("Allemand");
    expect(languageName("de", "en")).toBe("German");
  });
});

describe("daysUntil", () => {
  const now = new Date("2027-01-01T10:00:00Z");

  it("counts whole days", () => {
    expect(daysUntil(new Date("2027-01-04T11:00:00Z"), now)).toBe(3);
  });

  it("never goes negative", () => {
    expect(daysUntil(new Date("2026-12-01T00:00:00Z"), now)).toBe(0);
  });
});
