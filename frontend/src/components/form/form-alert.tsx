"use client";

import { CircleAlert } from "lucide-react";
import { useTranslations } from "next-intl";

import type { ErrorCode } from "@/lib/api/errors";

/** Form-level error announced to screen readers. */
export function FormAlert({ code }: { code: ErrorCode | null }) {
  const t = useTranslations("Errors");
  if (!code) return null;

  return (
    <div
      role="alert"
      className="flex animate-fade-up items-start gap-2.5 rounded-xl border border-destructive/25 bg-destructive/8 px-3.5 py-3 text-sm text-destructive"
    >
      <CircleAlert className="mt-0.5 size-4 shrink-0" aria-hidden />
      <p>{t(code)}</p>
    </div>
  );
}
