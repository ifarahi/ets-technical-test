import "server-only";

import { apiFetch } from "@/lib/api/client";
import type { TestSessionPage } from "@/lib/api/types";
import { requireToken } from "@/lib/auth/session";

import { PAGE_SIZE, type SessionFilters } from "./filters";

export { parseSessionFilters } from "./filters";

export async function getSessions({ page, language }: SessionFilters) {
  return apiFetch<TestSessionPage>("/sessions", {
    token: await requireToken(),
    query: { page, limit: PAGE_SIZE, language },
  });
}
