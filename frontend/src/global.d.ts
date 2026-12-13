import type { routing } from "@/i18n/routing";

import type messages from "../messages/fr.json";

// Type-safe translations: unknown keys and missing ICU arguments fail the build.
declare module "next-intl" {
  interface AppConfig {
    Locale: (typeof routing.locales)[number];
    Messages: typeof messages;
  }
}
