import type { Metadata } from "next";
import { useTranslations } from "next-intl";
import { getTranslations } from "next-intl/server";
import { Suspense } from "react";

import { Skeleton } from "@/components/ui/skeleton";
import { LoginForm } from "@/features/auth/components/login-form";
import { Link } from "@/i18n/navigation";
import { safeRedirectPath } from "@/lib/auth/redirect";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("Login");
  return { title: t("metaTitle") };
}

/** Demo credentials help reviewers; hide them with NEXT_PUBLIC_SHOW_DEMO_ACCOUNT=0. */
const SHOW_DEMO = process.env.NEXT_PUBLIC_SHOW_DEMO_ACCOUNT !== "0";

export default function LoginPage({ searchParams }: PageProps<"/[locale]/login">) {
  const t = useTranslations("Login");

  return (
    <div className="space-y-8">
      <div className="space-y-2">
        <h1 className="text-3xl font-semibold">{t("title")}</h1>
        <p className="text-muted-foreground">{t("subtitle")}</p>
      </div>

      {/* Search params are request data: only this part waits for them. */}
      <Suspense fallback={<FormSkeleton />}>
        <LoginFormFromParams searchParams={searchParams} />
      </Suspense>

      <p className="text-center text-sm text-muted-foreground">
        {t("noAccount")}{" "}
        <Link
          href="/register"
          className="font-medium text-primary underline-offset-4 hover:underline"
        >
          {t("registerLink")}
        </Link>
      </p>

      {SHOW_DEMO && (
        <p className="rounded-xl bg-muted/70 px-3 py-2 text-center font-mono text-xs text-muted-foreground">
          {t("demoHint", { email: "candidate@ets.test", password: "Candidate#2026" })}
        </p>
      )}
    </div>
  );
}

async function LoginFormFromParams({
  searchParams,
}: Pick<PageProps<"/[locale]/login">, "searchParams">) {
  const { from, expired } = await searchParams;
  const target = typeof from === "string" ? safeRedirectPath(from) : undefined;

  return <LoginForm from={target} expired={expired !== undefined} />;
}

function FormSkeleton() {
  return (
    <div className="space-y-5" aria-hidden>
      {[0, 1].map((i) => (
        <div key={i} className="space-y-2">
          <Skeleton className="h-4 w-24" />
          <Skeleton className="h-10 w-full rounded-xl" />
        </div>
      ))}
      <Skeleton className="h-10 w-full rounded-xl" />
    </div>
  );
}
