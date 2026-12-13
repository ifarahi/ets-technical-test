import { z } from "zod";

import type messages from "../../messages/fr.json";

/**
 * Schemas carry translation keys instead of messages, so the very same schema
 * validates on the client (translated by the form) and in Server Actions.
 */
export type ValidationKey = Extract<keyof (typeof messages)["Validation"], string>;

const key = (k: ValidationKey) => k;

export const nameField = z
  .string()
  .trim()
  .min(1, key("nameRequired"))
  .pipe(z.string().min(2, key("nameLength")).max(100, key("nameLength")));

export const emailField = z
  .string()
  .trim()
  .min(1, key("emailRequired"))
  .pipe(z.email(key("emailInvalid")).max(180, key("emailInvalid")));

/** Login only checks presence: strength rules must not leak on sign-in. */
export const currentPasswordField = z.string().min(1, key("passwordRequired"));

export const newPasswordField = z
  .string()
  .min(1, key("passwordRequired"))
  .pipe(z.string().min(8, key("passwordLength")).max(128, key("passwordLength")));

/** Maps a field rejected by the API to the most helpful message. */
export const API_FIELD_MESSAGES: Record<string, ValidationKey> = {
  name: "nameLength",
  email: "emailInvalid",
  password: "passwordWeak",
};
