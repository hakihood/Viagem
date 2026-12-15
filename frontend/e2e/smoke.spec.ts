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
  // The map fills the whole screen. MapLibre's own CSS once overrode our
  // positioning and left the map 0 px tall, which a visible canvas did not reveal.
  const viewport = page.viewportSize();
  expect(await page.getByTestId("map").boundingBox()).toEqual({
    x: 0,
    y: 0,
    width: viewport?.width,
    height: viewport?.height,
  });
  await expect(page.getByRole("search", { name: "Hledání" })).toBeAttached();
  await expect(page.getByRole("navigation", { name: "Ovládání mapy" })).toBeAttached();

  // The map route is also reachable directly, for shared links.
  await page.reload();
  await expect(page.locator(".maplibregl-canvas")).toBeVisible();
  expect(errors).toEqual([]);
});
