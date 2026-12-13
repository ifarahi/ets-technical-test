import en from "../../../messages/en.json";
import fr from "../../../messages/fr.json";
import { KNOWN_ERROR_CODES } from "@/lib/api/errors";

const keys = (obj: object, prefix = ""): string[] =>
  Object.entries(obj).flatMap(([key, value]) =>
    typeof value === "object" ? keys(value, `${prefix}${key}.`) : [`${prefix}${key}`],
  );

describe("translation catalogs", () => {
  it("define the same keys in French and English", () => {
    expect(keys(en).sort()).toEqual(keys(fr).sort());
  });

  it("translate every error code the UI can show", () => {
    expect(Object.keys(fr.Errors).sort()).toEqual([...KNOWN_ERROR_CODES].sort());
  });
});
