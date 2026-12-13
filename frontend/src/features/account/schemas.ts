import { z } from "zod";

import { emailField, nameField } from "@/lib/validation";

export const profileSchema = z.object({
  name: nameField,
  email: emailField,
});

/** PATCH semantics: only the fields the user changed are sent. */
export const profilePatchSchema = profileSchema
  .partial()
  .refine((patch) => Object.keys(patch).length > 0);

export type ProfileInput = z.input<typeof profileSchema>;
