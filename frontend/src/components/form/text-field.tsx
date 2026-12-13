"use client";

import { Eye, EyeOff } from "lucide-react";
import { useTranslations } from "next-intl";
import { type ComponentProps, useId, useState } from "react";
import type { FieldError as RhfFieldError } from "react-hook-form";

import { Field, FieldDescription, FieldError, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import type { ValidationKey } from "@/lib/validation";

type TextFieldProps = Omit<ComponentProps<"input">, "id"> & {
  label: string;
  description?: string;
  /** react-hook-form error; its message is a Validation translation key. */
  error?: RhfFieldError;
  /** Adds a show/hide toggle to password inputs. */
  revealable?: boolean;
  revealLabels?: { show: string; hide: string };
};

/** Accessible labelled input wired for react-hook-form's `register()`. */
export function TextField({
  label,
  description,
  error,
  type = "text",
  revealable = false,
  revealLabels = { show: "Show", hide: "Hide" },
  ...inputProps
}: TextFieldProps) {
  const t = useTranslations("Validation");
  const id = useId();
  const [revealed, setRevealed] = useState(false);

  const descriptionId = description ? `${id}-description` : undefined;
  const errorId = error ? `${id}-error` : undefined;
  const message = error?.message ? t(error.message as ValidationKey) : undefined;

  return (
    <Field data-invalid={Boolean(error) || undefined}>
      <FieldLabel htmlFor={id}>{label}</FieldLabel>
      <div className="relative">
        <Input
          id={id}
          type={revealable && revealed ? "text" : type}
          aria-invalid={Boolean(error) || undefined}
          aria-describedby={[descriptionId, errorId].filter(Boolean).join(" ") || undefined}
          className="h-11 rounded-xl bg-background/70 px-3.5 md:h-10"
          {...inputProps}
        />
        {revealable && (
          <button
            type="button"
            onClick={() => setRevealed((v) => !v)}
            aria-label={revealed ? revealLabels.hide : revealLabels.show}
            aria-pressed={revealed}
            className="absolute inset-y-0 right-1 my-auto grid size-9 place-items-center rounded-lg text-muted-foreground outline-none hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50"
          >
            {revealed ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
          </button>
        )}
      </div>
      {description && !error && (
        <FieldDescription id={descriptionId}>{description}</FieldDescription>
      )}
      <FieldError id={errorId}>{message}</FieldError>
    </Field>
  );
}
