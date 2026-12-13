import type { Metadata } from "next";
import { useTranslations } from "next-intl";
import { getFormatter, getTranslations } from "next-intl/server";
import { Suspense } from "react";

import { PageHeader } from "@/components/layout/page-header";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Separator } from "@/components/ui/separator";
import { Skeleton } from "@/components/ui/skeleton";
import { ProfileForm } from "@/features/account/components/profile-form";
import { requireUser } from "@/lib/auth/session";
import { initials } from "@/lib/format";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("Account");
  return { title: t("metaTitle") };
}

export default function AccountPage() {
  const t = useTranslations("Account");

  return (
    <div className="mx-auto max-w-3xl space-y-8">
      <PageHeader title={t("title")} description={t("subtitle")} />
      <Suspense fallback={<ProfileSkeleton />}>
        <Profile />
      </Suspense>
    </div>
  );
}

async function Profile() {
  const [user, t, format] = await Promise.all([
    requireUser(),
    getTranslations("Account"),
    getFormatter(),
  ]);

  return (
    <Card className="animate-fade-up overflow-hidden pt-0">
      <div className="h-20 bg-linear-to-r from-brand/15 to-brand-2/15" aria-hidden />
      <CardHeader className="-mt-12 gap-4">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-end">
          <Avatar className="size-20 ring-4 ring-card">
            <AvatarFallback className="bg-linear-to-br from-brand to-brand-2 text-2xl font-semibold text-white">
              {initials(user.name)}
            </AvatarFallback>
          </Avatar>
          <div className="min-w-0 space-y-0.5 pb-1">
            <p className="truncate text-xl font-semibold">{user.name}</p>
            <p className="truncate text-sm text-muted-foreground">{user.email}</p>
            <p className="text-xs text-muted-foreground">
              {t("memberSince", {
                date: format.dateTime(new Date(user.createdAt), { dateStyle: "long" }),
              })}
            </p>
          </div>
        </div>
      </CardHeader>
      <Separator />
      <CardHeader>
        <CardTitle>{t("profileTitle")}</CardTitle>
        <CardDescription>{t("profileDescription")}</CardDescription>
      </CardHeader>
      <CardContent>
        <ProfileForm defaultValues={{ name: user.name, email: user.email }} />
      </CardContent>
    </Card>
  );
}

function ProfileSkeleton() {
  return (
    <div className="space-y-6 rounded-xl border bg-card p-6" aria-busy>
      <div className="flex items-end gap-4">
        <Skeleton className="size-20 rounded-full" />
        <div className="space-y-2">
          <Skeleton className="h-5 w-40" />
          <Skeleton className="h-4 w-56" />
        </div>
      </div>
      <div className="grid gap-5 sm:grid-cols-2">
        <Skeleton className="h-16" />
        <Skeleton className="h-16" />
      </div>
    </div>
  );
}
