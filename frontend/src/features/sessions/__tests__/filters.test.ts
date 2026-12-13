import { parseSessionFilters } from "../filters";

describe("parseSessionFilters", () => {
  it("reads a valid page and language", () => {
    expect(parseSessionFilters({ page: "3", language: "de" })).toEqual({ page: 3, language: "de" });
  });

  it.each([
    [{}, { page: 1, language: undefined }],
    [{ page: "0" }, { page: 1, language: undefined }],
    [{ page: "-2" }, { page: 1, language: undefined }],
    [{ page: "1.5" }, { page: 1, language: undefined }],
    [
      { page: "abc", language: "klingon" },
      { page: 1, language: undefined },
    ],
    [
      { page: ["2", "3"], language: ["fr"] },
      { page: 1, language: undefined },
    ],
  ])("falls back to defaults for %o", (params, expected) => {
    expect(parseSessionFilters(params)).toEqual(expected);
  });
});
