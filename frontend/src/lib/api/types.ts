/** Wire types of the Symfony REST API (see backend /api/docs). */

export const LANGUAGES = ["ar", "zh", "nl", "en", "fr", "de", "it", "ja", "pt", "es"] as const;

export type LanguageCode = (typeof LANGUAGES)[number];

export type User = {
  id: string;
  name: string;
  email: string;
  roles: string[];
  createdAt: string;
};

export type AuthResponse = {
  token: string;
  user: User;
};

export type TestSession = {
  id: string;
  language: LanguageCode;
  /** ISO 8601, UTC. */
  startsAt: string;
  location: string;
  capacity: number;
  availableSeats: number;
  isFull: boolean;
  bookedByMe: boolean;
};

export type Pagination = {
  page: number;
  limit: number;
  totalItems: number;
  totalPages: number;
};

export type TestSessionPage = {
  items: TestSession[];
  pagination: Pagination;
};

export type Reservation = {
  id: string;
  reservedAt: string;
  session: TestSession;
};

/** RFC 9457 problem details, with the API's stable machine-readable `code`. */
export type Problem = {
  type?: string;
  title?: string;
  status: number;
  detail?: string;
  code?: string;
  violations?: Array<{ field: string; message: string }>;
};
