"use client";

import { LogOut, UserRound } from "lucide-react";
import { useLocale, useTranslations } from "next-intl";
import { useRef } from "react";

import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { logout } from "@/features/auth/actions";
import { useRouter } from "@/i18n/navigation";
import { initials } from "@/lib/format";

export function UserMenuClient({ name, email }: { name: string; email: string }) {
  const t = useTranslations("Nav");
  const locale = useLocale();
  const router = useRouter();
  const logoutForm = useRef<HTMLFormElement>(null);

  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger
          render={
            <Button
              variant="ghost"
              size="icon"
              className="rounded-full"
              aria-label={t("userMenu")}
            />
          }
        >
          <Avatar>
            <AvatarFallback className="bg-linear-to-br from-brand to-brand-2 text-xs font-semibold text-white">
              {initials(name)}
            </AvatarFallback>
          </Avatar>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" className="w-60">
          <DropdownMenuGroup>
            <DropdownMenuLabel className="flex flex-col gap-0.5 py-2">
              <span className="truncate text-sm font-medium text-foreground">{name}</span>
              <span className="truncate text-xs font-normal">{email}</span>
            </DropdownMenuLabel>
          </DropdownMenuGroup>
          <DropdownMenuSeparator />
          <DropdownMenuItem onClick={() => router.push("/account")}>
            <UserRound />
            {t("account")}
          </DropdownMenuItem>
          <DropdownMenuItem
            variant="destructive"
            onClick={() => logoutForm.current?.requestSubmit()}
          >
            <LogOut />
            {t("logout")}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      {/* A real form: logging out also works before hydration. */}
      <form ref={logoutForm} action={logout} hidden>
        <input type="hidden" name="locale" value={locale} />
      </form>
    </>
  );
}
