import { requireUser } from "@/lib/auth/session";

import { UserMenuClient } from "./user-menu-client";

/** Reads the session, so it streams in behind a Suspense boundary. */
export async function UserMenu() {
  const { name, email } = await requireUser();
  return <UserMenuClient name={name} email={email} />;
}
