import type { LanguageCode } from "@/lib/api/types";
import { cn } from "@/lib/utils";

/** ISO code chip, e.g. "EN", in the brand's sage tones. */
export function LanguageBadge({ code, className }: { code: LanguageCode; className?: string }) {
  return (
    <span
      aria-hidden
      className={cn(
        "grid size-10 shrink-0 place-items-center rounded-md bg-secondary text-xs font-bold tracking-wider text-secondary-foreground uppercase",
        className,
      )}
    >
      {code}
    </span>
  );
}
