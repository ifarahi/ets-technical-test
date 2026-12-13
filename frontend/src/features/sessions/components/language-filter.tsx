"use client";

import { useLocale, useTranslations } from "next-intl";
import { useTransition } from "react";

import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import { useRouter } from "@/i18n/navigation";
import { LANGUAGES, type LanguageCode } from "@/lib/api/types";
import { languageName } from "@/lib/format";

const ALL = "all";

export function LanguageFilter({ value }: { value?: LanguageCode }) {
  const t = useTranslations("Sessions");
  const locale = useLocale();
  const router = useRouter();
  const [pending, startTransition] = useTransition();

  const items = [
    { value: ALL, label: t("allLanguages") },
    ...LANGUAGES.map((code) => ({ value: code, label: languageName(code, locale) })).sort((a, b) =>
      a.label.localeCompare(b.label, locale),
    ),
  ];

  function onChange(next: string | null) {
    startTransition(() => {
      // A new filter always starts back on page 1.
      router.push(
        { pathname: "/sessions", query: next && next !== ALL ? { language: next } : {} },
        { scroll: false },
      );
    });
  }

  return (
    <div className="flex items-center gap-2">
      {pending && <Spinner className="text-muted-foreground" aria-hidden />}
      <Select items={items} value={value ?? ALL} onValueChange={onChange}>
        <SelectTrigger
          aria-label={t("filterLabel")}
          className="h-10 w-full min-w-52 rounded-xl bg-background/70 sm:w-auto"
        >
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          {items.map((item) => (
            <SelectItem key={item.value} value={item.value}>
              {item.label}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  );
}
