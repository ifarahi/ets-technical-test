import { expect, test } from "./fixtures";

test("update my name and email", async ({ page, account }) => {
  await page.goto("/account");
  await expect(page.getByText(account.email).first()).toBeVisible();

  const save = page.getByRole("button", { name: "Enregistrer" });
  await expect(save).toBeDisabled();

  const email = account.email.replace("e2e-", "e2e-updated-");
  await page.getByLabel("Nom complet").fill("Alex Updated");
  await page.getByLabel("Adresse email").fill(email);
  await save.click();

  await expect(page.getByText("Profil mis à jour.")).toBeVisible();
  await expect(page.getByText(email).first()).toBeVisible();
  await expect(page.getByText("Alex Updated").first()).toBeVisible();
});

test("invalid values are rejected before reaching the API", async ({ page, account }) => {
  void account;
  await page.goto("/account");
  await page.getByLabel("Adresse email").fill("not-an-email");
  await page.getByRole("button", { name: "Enregistrer" }).click();

  await expect(page.getByText("Cette adresse email n'est pas valide.")).toBeVisible();
});
