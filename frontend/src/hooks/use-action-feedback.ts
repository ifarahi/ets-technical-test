"use client";

import { useTranslations } from "next-intl";
import { useCallback } from "react";
import { toast } from "sonner";

import { useRouter } from "@/i18n/navigation";
import type { ActionFailure } from "@/lib/actions/result";

/** Shared handling of failed mutations: toast, or back to login if signed out. */
export function useActionFailure() {
  const t = useTranslations("Errors");
  const router = useRouter();

  return useCallback(
    (failure: ActionFailure) => {
      if (failure.code === "unauthorized") {
        router.replace("/login?expired=1");
        return;
      }
      toast.error(t(failure.code));
    },
    [router, t],
  );
}
