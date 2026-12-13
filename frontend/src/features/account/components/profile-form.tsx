"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useTranslations } from "next-intl";
import { useState, useTransition } from "react";
import { useForm } from "react-hook-form";
import { toast } from "sonner";

import { FormAlert } from "@/components/form/form-alert";
import { SubmitButton } from "@/components/form/submit-button";
import { TextField } from "@/components/form/text-field";
import { FieldGroup } from "@/components/ui/field";
import { useActionFailure } from "@/hooks/use-action-feedback";
import { applyFieldErrors } from "@/lib/actions/field-errors";
import type { ErrorCode } from "@/lib/api/errors";

import { updateProfile } from "../actions";
import { type ProfileInput, profileSchema } from "../schemas";

const FIELDS = ["name", "email"] as const;

export function ProfileForm({ defaultValues }: { defaultValues: ProfileInput }) {
  const t = useTranslations("Account");
  const onFailure = useActionFailure();
  const [pending, startTransition] = useTransition();
  const [error, setError] = useState<ErrorCode | null>(null);

  const form = useForm<ProfileInput>({
    resolver: zodResolver(profileSchema),
    defaultValues,
  });
  const { errors, isDirty, dirtyFields } = form.formState;

  const onSubmit = form.handleSubmit((values) => {
    setError(null);
    // PATCH only what changed.
    const patch = Object.fromEntries(
      FIELDS.filter((field) => dirtyFields[field]).map((field) => [field, values[field]]),
    );

    startTransition(async () => {
      const result = await updateProfile(patch);
      if (result.ok) {
        form.reset(result.data);
        toast.success(t("saved"));
        return;
      }
      if (result.code === "unauthorized") return onFailure(result);
      if (!applyFieldErrors(result, form.setError, FIELDS)) setError(result.code);
    });
  });

  return (
    <form method="post" onSubmit={onSubmit} noValidate>
      <FieldGroup className="gap-5">
        <FormAlert code={error} />
        <div className="grid gap-5 sm:grid-cols-2">
          <TextField
            label={t("name")}
            autoComplete="name"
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
        </div>
        <div className="flex justify-end">
          <SubmitButton
            pending={pending}
            disabled={!isDirty || pending}
            className="w-full sm:w-auto sm:px-6"
          >
            {t("save")}
          </SubmitButton>
        </div>
      </FieldGroup>
    </form>
  );
}
