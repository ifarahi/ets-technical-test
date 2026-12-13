"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useLocale, useTranslations } from "next-intl";
import { useState, useTransition } from "react";
import { useForm } from "react-hook-form";

import { FormAlert } from "@/components/form/form-alert";
import { SubmitButton } from "@/components/form/submit-button";
import { TextField } from "@/components/form/text-field";
import { FieldGroup } from "@/components/ui/field";
import type { ErrorCode } from "@/lib/api/errors";

import { login } from "../actions";
import { type LoginInput, loginSchema } from "../schemas";

type LoginFormProps = {
  /** Page the visitor wanted before being sent to the login page. */
  from?: string;
  /** The previous session expired: explain why the user is here. */
  expired?: boolean;
};

export function LoginForm({ from, expired = false }: LoginFormProps) {
  const t = useTranslations("Login");
  const common = useTranslations("Common");
  const locale = useLocale();
  const [pending, startTransition] = useTransition();
  const [error, setError] = useState<ErrorCode | null>(expired ? "unauthorized" : null);

  const form = useForm<LoginInput>({
    resolver: zodResolver(loginSchema),
    defaultValues: { email: "", password: "" },
  });
  const { errors } = form.formState;

  const onSubmit = form.handleSubmit((values) => {
    setError(null);
    startTransition(async () => {
      // Redirects on success, so only failures come back.
      const result = await login(values, locale, from);
      if (result && !result.ok) {
        setError(result.code);
        form.resetField("password");
        form.setFocus("password");
      }
    });
  });

  return (
    <form method="post" onSubmit={onSubmit} noValidate>
      <FieldGroup className="gap-5">
        <FormAlert code={error} />
        <TextField
          label={t("email")}
          type="email"
          autoComplete="email"
          inputMode="email"
          autoFocus
          error={errors.email}
          {...form.register("email")}
        />
        <TextField
          label={t("password")}
          type="password"
          autoComplete="current-password"
          revealable
          revealLabels={{ show: common("showPassword"), hide: common("hidePassword") }}
          error={errors.password}
          {...form.register("password")}
        />
        <SubmitButton pending={pending}>{t("submit")}</SubmitButton>
      </FieldGroup>
    </form>
  );
}
