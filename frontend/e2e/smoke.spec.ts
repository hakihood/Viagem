import { expect, test } from "@playwright/test";

test("a visitor goes from the landing page to the map shell", async ({ page }) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  page.on("console", (message) => {
    if (message.type() === "error") errors.push(message.text());
  });

  await page.goto("/");
  await page.getByRole("link", { name: "Otevřít mapu" }).click();

  await expect(page).toHaveURL("/mapa");
  await expect(page.getByRole("heading", { name: "Mapa parcel okresu Jičín" })).toBeAttached();
  await expect(page.locator(".maplibregl-canvas")).toBeVisible();
  await expect(page.getByRole("search", { name: "Hledání" })).toBeAttached();
  await expect(page.getByRole("navigation", { name: "Ovládání mapy" })).toBeAttached();
  expect(errors).toEqual([]);
});

test("the map route opens directly", async ({ page }) => {
  await page.goto("/mapa");

  await expect(page.locator(".maplibregl-canvas")).toBeVisible();
});
