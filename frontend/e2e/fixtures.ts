import { expect, type Page, test as base } from "@playwright/test";

export const DEMO = { email: "candidate@ets.test", password: "Candidate#2026" };

type Account = { name: string; email: string; password: string };

/** Registers a brand-new account, so tests never depend on each other. */
export async function registerAccount(page: Page): Promise<Account> {
  const id = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
  const account = {
    name: "Alex Martin",
    email: `e2e-${id}@example.test`,
    password: `E2e#${id}!Zq`,
  };

  await page.goto("/register");
  await page.getByLabel("Nom complet").fill(account.name);
  await page.getByLabel("Adresse email").fill(account.email);
  await page.getByLabel("Mot de passe", { exact: true }).fill(account.password);
  await page.getByRole("button", { name: "Créer mon compte" }).click();
  // Password hashing makes sign-up deliberately slow.
  await expect(page).toHaveURL(/\/sessions$/, { timeout: 15_000 });

  return account;
}

/** A random TEST-NET-2 address (RFC 5737). */
const randomIp = () => `198.51.100.${1 + Math.floor(Math.random() * 254)}`;

export const test = base.extend<{ account: Account }>({
  // Each test is a distinct visitor: per-IP rate limits (registration, login)
  // then behave as in real life instead of piling up on the test runner's IP.
  extraHTTPHeaders: async ({}, use) => {
    await use({ "X-Forwarded-For": randomIp() });
  },
  account: async ({ page }, use) => {
    await use(await registerAccount(page));
  },
});

export { expect };
