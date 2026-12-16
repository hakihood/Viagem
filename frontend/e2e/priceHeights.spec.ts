import { expect, test } from "@playwright/test";

const ATTRIBUTES = /\/api\/admin\/parcels\/attributes/;

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("the admin's prices load only while parcels are raised by their price", async ({ page }) => {
  await page.goto("/admin");
  await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
  await page.getByLabel("Heslo").fill("admin");
  await page.getByRole("button", { name: "Přihlásit" }).click();
  await expect(page.getByRole("heading", { name: "Nabídky k prodeji" })).toBeVisible();

  const requests: string[] = [];
  page.on("request", (request) => requests.push(request.url()));

  // Valdštejnovo náměstí, where the fixture has parcels.
  await page.goto("/mapa#17/50.436/15.3507");
  const button = page.getByRole("button", { name: "3D", exact: true });
  await expect(button).toBeVisible();
  await page.waitForLoadState("networkidle");
  expect(requests.filter((url) => ATTRIBUTES.test(url))).toEqual([]);

  await button.click();
  const panel = page.getByRole("region", { name: "Pohled 3D" });
  await expect(panel.getByRole("radio", { name: "Podle výměry" })).toBeChecked();
  expect(requests.filter((url) => ATTRIBUTES.test(url))).toEqual([]);

  await panel.getByRole("radio", { name: "Podle základní ceny z BPEJ" }).check();
  await expect.poll(() => requests.filter((url) => ATTRIBUTES.test(url)).length).toBe(1);
});
