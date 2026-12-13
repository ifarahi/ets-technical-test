import { expect, test } from "./fixtures";

test("book a session, see it in my reservations, then cancel it", async ({ page, account }) => {
  void account; // signed in as a fresh user, on /sessions

  // Pin the card by its accessible name: its buttons change once booked.
  const bookable = page
    .getByRole("article")
    .filter({ has: page.getByRole("button", { name: "Réserver", exact: true }) })
    .first();
  const label = (await bookable.getAttribute("aria-label")) ?? "";
  const card = page.getByRole("article", { name: label, exact: true });
  const language = await card.getByRole("heading").innerText();

  await card.getByRole("button", { name: "Réserver", exact: true }).click();
  const dialog = page.getByRole("alertdialog");
  await expect(dialog).toContainText(language);
  await dialog.getByRole("button", { name: "Confirmer" }).click();

  await expect(page.getByText("Réservation confirmée. À bientôt !")).toBeVisible();
  await expect(card.getByRole("button", { name: "Réservée" })).toBeDisabled();

  await page.goto("/reservations");
  await expect(page.getByRole("region", { name: "Prochaine session" })).toContainText(language);
  await expect(page.getByRole("tab", { name: /À venir/ })).toContainText("1");

  await page.getByRole("button", { name: "Annuler" }).first().click();
  await page.getByRole("alertdialog").getByRole("button", { name: "Oui, annuler" }).click();

  await expect(page.getByText("Réservation annulée.")).toBeVisible();
  await expect(page.getByText("Aucune session à venir")).toBeVisible();
});

test("sessions are paginated and filterable", async ({ page, account }) => {
  void account;

  const pagination = page.getByRole("navigation", { name: "Pagination" });
  await expect(pagination.getByText(/Page 1 sur \d+/)).toBeVisible();
  await pagination.getByRole("link", { name: /Suivant/ }).click();
  await expect(page).toHaveURL(/\/sessions\?page=2$/);
  await expect(pagination.getByText(/Page 2 sur \d+/)).toBeVisible();

  await page.getByRole("combobox", { name: "Langue de l'examen" }).click();
  await page.getByRole("option", { name: "Allemand" }).click();
  await expect(page).toHaveURL(/\/sessions\?language=de$/);
  for (const heading of await page.getByRole("listitem").getByRole("heading").all()) {
    await expect(heading).toHaveText("Allemand");
  }
});
