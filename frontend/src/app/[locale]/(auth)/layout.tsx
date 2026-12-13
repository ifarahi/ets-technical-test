import { CalendarCheck, Globe2, ShieldCheck } from "lucide-react";
import { getTranslations } from "next-intl/server";

import { LocaleSwitcher } from "@/components/layout/locale-switcher";
import { Logo } from "@/components/layout/logo";
import { ThemeToggle } from "@/components/layout/theme-toggle";

/** Split screen: brand story on the left (desktop only), form on the right. */
export default async function AuthLayout({ children }: LayoutProps<"/[locale]">) {
  const t = await getTranslations("Brand");
  const features = [
    { icon: Globe2, label: t("featureLanguages") },
    { icon: CalendarCheck, label: t("featureRealtime") },
    { icon: ShieldCheck, label: t("featureFlexible") },
  ];

  return (
    <div className="grid min-h-dvh lg:grid-cols-[1.05fr_1fr]">
      <aside className="relative hidden overflow-hidden bg-brand p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <Logo inverted className="relative text-lg" />
        <div className="relative max-w-md space-y-8">
          <span aria-hidden className="block h-1 w-16 bg-cta" />
          <h2 className="text-4xl leading-tight font-bold">{t("headline")}</h2>
          <p className="text-lg text-white/75">{t("lead")}</p>
          <ul className="space-y-3">
            {features.map(({ icon: Icon, label }) => (
              <li key={label} className="flex items-center gap-3 text-white/90">
                <span className="grid size-9 place-items-center rounded-md bg-white/10 text-cta">
                  <Icon className="size-4.5" aria-hidden />
                </span>
                {label}
              </li>
            ))}
          </ul>
        </div>
        <p className="relative text-sm text-white/50">{t("copyright")}</p>
      </aside>

      <div className="flex flex-col">
        <div className="flex items-center justify-between p-4 sm:p-6">
          <Logo className="lg:invisible" />
          <div className="flex items-center gap-1">
            <LocaleSwitcher />
            <ThemeToggle />
          </div>
        </div>
        <main id="main" className="flex flex-1 items-center justify-center px-4 pb-16 sm:px-6">
          <div className="w-full max-w-sm animate-fade-up">{children}</div>
        </main>
      </div>
    </div>
  );
}
