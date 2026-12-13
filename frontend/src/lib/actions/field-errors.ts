import type { FieldValues, Path, UseFormSetError } from "react-hook-form";

import type { ActionFailure } from "@/lib/actions/result";
import { API_FIELD_MESSAGES } from "@/lib/validation";

/**
 * Pushes server-side failures onto form fields when they belong to one.
 * Returns true when the failure was fully handled at field level.
 */
export function applyFieldErrors<T extends FieldValues>(
  failure: ActionFailure,
  setError: UseFormSetError<T>,
  fields: readonly Path<T>[],
): boolean {
  if (failure.code === "email_already_used" && fields.includes("email" as Path<T>)) {
    setError("email" as Path<T>, { message: "emailTaken" }, { shouldFocus: true });
    return true;
  }

  const rejected = (failure.fields ?? []).filter((f): f is Path<T> =>
    fields.includes(f as Path<T>),
  );
  rejected.forEach((field, index) =>
    setError(
      field,
      { message: API_FIELD_MESSAGES[field] ?? "emailInvalid" },
      { shouldFocus: index === 0 },
    ),
  );
  return rejected.length > 0;
}
