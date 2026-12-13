import { LANGUAGES, type LanguageCode } from "@/lib/api/types";

export const PAGE_SIZE = 9;

export type SessionFilters = {
  page: number;
  language?: LanguageCode;
};

/** Parses untrusted search params into safe filters (bad input = defaults). */
export function parseSessionFilters(
  params: Record<string, string | string[] | undefined>,
): SessionFilters {
  const page = Number(params.page);
  const language = params.language;

  return {
    page: Number.isInteger(page) && page > 0 ? page : 1,
    language: LANGUAGES.includes(language as LanguageCode) ? (language as LanguageCode) : undefined,
  };
}
