import { defineRouting } from "next-intl/routing";

export const routing = defineRouting({
  locales: ["fr", "en"],
  defaultLocale: "fr",
  // French URLs stay clean (/sessions), English ones are prefixed (/en/sessions).
  localePrefix: "as-needed",
});

export type AppLocale = (typeof routing.locales)[number];
