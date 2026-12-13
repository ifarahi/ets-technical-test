/** Two-letter initials for avatars: "Jane Doe" → "JD". */
export function initials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  const letters = parts.length > 1 ? [parts[0], parts.at(-1)] : parts;
  return letters
    .map((part) => part?.charAt(0).toUpperCase() ?? "")
    .join("")
    .slice(0, 2);
}

/** Localized language name from an ISO 639-1 code: ("de", "fr") → "allemand". */
export function languageName(code: string, locale: string): string {
  const name = new Intl.DisplayNames([locale], { type: "language" }).of(code) ?? code;
  return name.charAt(0).toLocaleUpperCase(locale) + name.slice(1);
}

/** Whole calendar days between two instants, never negative. */
export function daysUntil(target: Date, now: Date): number {
  const day = 24 * 60 * 60 * 1000;
  return Math.max(0, Math.floor((target.getTime() - now.getTime()) / day));
}
