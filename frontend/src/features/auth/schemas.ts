import { z } from "zod";

import { currentPasswordField, emailField, nameField, newPasswordField } from "@/lib/validation";

export const loginSchema = z.object({
  email: emailField,
  password: currentPasswordField,
});

export const registerSchema = z.object({
  name: nameField,
  email: emailField,
  password: newPasswordField,
});

export type LoginInput = z.input<typeof loginSchema>;
export type RegisterInput = z.input<typeof registerSchema>;
