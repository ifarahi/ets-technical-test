import type { LanguageCode } from "@/lib/api/types";
import { cn } from "@/lib/utils";

/** A stable hue per language, so a language is recognizable at a glance. */
const HUES: Record<LanguageCode, number> = {
  ar: 160,
  zh: 25,
  nl: 55,
  en: 265,
  fr: 235,
  de: 85,
  it: 140,
  ja: 350,
  pt: 120,
  es: 40,
};

export function LanguageBadge({ code, className }: { code: LanguageCode; className?: string }) {
  const hue = HUES[code] ?? 265;

  return (
    <span
      aria-hidden
      style={{ "--hue": hue } as React.CSSProperties}
      className={cn(
        "grid size-10 shrink-0 place-items-center rounded-xl font-mono text-xs font-semibold tracking-wider uppercase",
        "bg-[oklch(0.94_0.05_var(--hue))] text-[oklch(0.42_0.13_var(--hue))]",
        "dark:bg-[oklch(0.3_0.07_var(--hue))] dark:text-[oklch(0.88_0.08_var(--hue))]",
        className,
      )}
    >
      {code}
    </span>
  );
}
