import type { Page } from "@playwright/test";

/** Counts the pixels of the screen that have exactly this colour. */
export async function countPixels(page: Page, color: readonly number[]): Promise<number> {
  const screenshot = await page.screenshot();
  return page.evaluate(
    async ([png, wanted]) => {
      const image = await fetch(`data:image/png;base64,${png}`);
      const bitmap = await createImageBitmap(await image.blob());
      const context = new OffscreenCanvas(bitmap.width, bitmap.height).getContext("2d");
      if (context === null) throw new Error("The browser has no 2D canvas");
      context.drawImage(bitmap, 0, 0);
      const { data } = context.getImageData(0, 0, bitmap.width, bitmap.height);
      let count = 0;
      for (let index = 0; index < data.length; index += 4) {
        if (wanted.every((channel, offset) => data[index + offset] === channel)) count++;
      }
      return count;
    },
    [screenshot.toString("base64"), color] as const,
  );
}
