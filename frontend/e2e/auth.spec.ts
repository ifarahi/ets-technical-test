import { DEMO, expect, test } from "./fixtures";

test.describe("authentication", () => {
  test("protected pages redirect to the login page and back", async ({ page }) => {
    await page.goto("/account");
    await expect(page).toHaveURL(/\/login\?from=%2Faccount$/);

    await page.getByLabel("Adresse email").fill(DEMO.email);
    await page.getByLabel("Mot de passe", { exact: true }).fill(DEMO.password);
    await page.getByRole("button", { name: "Se connecter" }).click();

    await expect(page).toHaveURL(/\/account$/);
    await expect(page.getByRole("heading", { name: "Mon compte" })).toBeVisible();
  });

  test("logging in lands on the reservations page", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel("Adresse email").fill(DEMO.email);
    await page.getByLabel("Mot de passe", { exact: true }).fill(DEMO.password);
    await page.getByRole("button", { name: "Se connecter" }).click();

    await expect(page).toHaveURL(/\/reservations$/);
    await expect(page.getByRole("heading", { name: "Mes réservations" })).toBeVisible();
  });

  test("wrong credentials show an error", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel("Adresse email").fill(DEMO.email);
    await page.getByLabel("Mot de passe", { exact: true }).fill("not-the-password");
    await page.getByRole("button", { name: "Se connecter" }).click();

    await expect(page.getByText("Email ou mot de passe incorrect.")).toBeVisible();
    await expect(page).toHaveURL(/\/login/);
  });

  test("the session cookie is httpOnly and logout clears it", async ({
    page,
    context,
    account,
  }) => {
    const cookie = (await context.cookies()).find((c) => c.name === "ets_session");
    expect(cookie?.httpOnly).toBe(true);
    expect(cookie?.sameSite).toBe("Lax");

    await page.getByRole("button", { name: "Menu du compte" }).click();
    await expect(page.getByText(account.email)).toBeVisible();
    await page.getByRole("menuitem", { name: "Se déconnecter" }).click();

    await expect(page).toHaveURL(/\/login$/);
    expect((await context.cookies()).some((c) => c.name === "ets_session")).toBe(false);
  });

  test("registering with a taken email explains the problem", async ({ page }) => {
    await page.goto("/register");
    await page.getByLabel("Nom complet").fill("Someone Else");
    await page.getByLabel("Adresse email").fill(DEMO.email);
    await page.getByLabel("Mot de passe", { exact: true }).fill("Another#Strong#Pass1");
    await page.getByRole("button", { name: "Créer mon compte" }).click();

    await expect(page.getByText("Un compte existe déjà avec cette adresse email.")).toBeVisible();
  });
});
