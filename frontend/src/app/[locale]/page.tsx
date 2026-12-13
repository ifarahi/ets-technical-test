import { getLocale } from "next-intl/server";

import { redirect } from "@/i18n/navigation";

/** The proxy already routes "/", this is a safety net. */
export default async function Home() {
  redirect({ href: "/reservations", locale: await getLocale() });
}
