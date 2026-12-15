import { expect, test } from "@playwright/test";

/** 1042/16 in KÚ Jičín, an ovocný sad of 11 417 m² with three bonitované díly in the fixture. */
const ORCHARD = 1_761_072_604;

// The stack needs the fixture parcels first: `npm run e2e:data`. With a cadastre API key in .env
// the admin sees the list vlastnictví, without one a note.
test("the admin sees the price, the třída ochrany and the cadastre note of a parcel", async ({
  page,
}) => {
  // The public sees no admin part.
  await page.goto(`/mapa?parcela=${ORCHARD}`);
  const sheet = page.getByRole("article", { name: "Detail parcely" });
  await expect(sheet.getByRole("heading", { name: "1042/16" })).toBeVisible();
  await expect(sheet.getByRole("region", { name: "Pro admina" })).toHaveCount(0);
  await expect(page.getByRole("button", { name: "Admin" })).toHaveCount(0);

  await page.goto("/admin");
  await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
  await page.getByLabel("Heslo").fill("admin");
  await page.getByRole("button", { name: "Přihlásit" }).click();
  await expect(page.getByRole("heading", { name: "Nabídky k prodeji" })).toBeVisible();

  await page.goto(`/mapa?parcela=${ORCHARD}`);
  const admin = page.getByRole("region", { name: "Pro admina" });
  // 1 948 × 17,92 + 4 972 × 9,34 + 4 497 × 8,35 = 118 896,59 Kč, třídy I and IV
  await expect(admin).toContainText("118 897");
  await expect(admin).toContainText("vyhlášky č. 441/2013 Sb.");
  await expect(admin).toContainText("I, IV");
  await expect(admin).toContainText(/List vlastnictví|Klíč k API tu není nastavený/);

  // The admin filters and the block finder.
  await page.getByRole("button", { name: "Admin" }).click();
  await page.getByLabel("BPEJ nebo jeho začátek").fill("320");
  await page.getByRole("button", { name: "Najít bloky" }).click();
  await expect(page.getByRole("region", { name: "Nástroje admina" })).toContainText("Počet bloků");
});
