"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useLocale, useTranslations } from "next-intl";
import { useState, useTransition } from "react";
import { useForm } from "react-hook-form";

import { FormAlert } from "@/components/form/form-alert";
import { SubmitButton } from "@/components/form/submit-button";
import { TextField } from "@/components/form/text-field";
import { FieldGroup } from "@/components/ui/field";
import { applyFieldErrors } from "@/lib/actions/field-errors";
import type { ErrorCode } from "@/lib/api/errors";

import { register } from "../actions";
import { type RegisterInput, registerSchema } from "../schemas";

const FIELDS = ["name", "email", "password"] as const;

export function RegisterForm() {
  const t = useTranslations("Register");
  const common = useTranslations("Common");
  const locale = useLocale();
  const [pending, startTransition] = useTransition();
  const [error, setError] = useState<ErrorCode | null>(null);

  const form = useForm<RegisterInput>({
    resolver: zodResolver(registerSchema),
    defaultValues: { name: "", email: "", password: "" },
  });
  const { errors } = form.formState;

  const onSubmit = form.handleSubmit((values) => {
    setError(null);
    startTransition(async () => {
      const result = await register(values, locale);
      if (result && !result.ok && !applyFieldErrors(result, form.setError, FIELDS)) {
        setError(result.code);
      }
    });
  });

  return (
    <form method="post" onSubmit={onSubmit} noValidate>
      <FieldGroup className="gap-5">
        <FormAlert code={error} />
        <TextField
          label={t("name")}
          autoComplete="name"
          autoFocus
          error={errors.name}
          {...form.register("name")}
        />
        <TextField
          label={t("email")}
          type="email"
          autoComplete="email"
          inputMode="email"
          error={errors.email}
          {...form.register("email")}
        />
        <TextField
          label={t("password")}
          type="password"
          autoComplete="new-password"
          description={t("passwordHint")}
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
