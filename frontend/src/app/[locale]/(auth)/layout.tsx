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
      <aside className="relative hidden overflow-hidden bg-[oklch(0.2_0.06_278)] p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div
          aria-hidden
          className="absolute inset-0 opacity-90"
          style={{
            background:
              "radial-gradient(70% 60% at 0% 0%, oklch(0.55 0.22 278 / 0.65), transparent 70%), radial-gradient(60% 50% at 100% 100%, oklch(0.65 0.2 320 / 0.5), transparent 70%)",
          }}
        />
        <div
          aria-hidden
          className="absolute inset-0 [background-image:linear-gradient(white_1px,transparent_1px),linear-gradient(90deg,white_1px,transparent_1px)] [background-size:48px_48px] opacity-[0.07]"
        />
        <Logo className="relative text-lg" />
        <div className="relative max-w-md space-y-8">
          <h2 className="text-4xl leading-tight font-semibold">{t("headline")}</h2>
          <p className="text-lg text-white/75">{t("lead")}</p>
          <ul className="space-y-3">
            {features.map(({ icon: Icon, label }) => (
              <li key={label} className="flex items-center gap-3 text-white/90">
                <span className="grid size-9 place-items-center rounded-lg bg-white/10 ring-1 ring-white/15 backdrop-blur">
                  <Icon className="size-4.5" aria-hidden />
                </span>
                {label}
              </li>
            ))}
          </ul>
        </div>
        <p className="relative text-sm text-white/50">{t("copyright")}</p>
      </aside>

      <div className="bg-aurora flex flex-col">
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
