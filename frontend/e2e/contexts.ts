import type { Page } from "@playwright/test";

declare global {
  interface Window {
    /** What recordContexts adds to the page. */
    contexts?: { context: WebGL2RenderingContext; draws: number }[];
  }
}

/**
 * Records every WebGL context the page makes and how many times it draws, so a test can tell
 * that a scene stands still and that leaving it frees its context. Call before page.goto.
 */
export async function recordContexts(page: Page): Promise<void> {
  await page.addInitScript(() => {
    const contexts: NonNullable<Window["contexts"]> = [];
    window.contexts = contexts;
    // oxlint-disable-next-line typescript/unbound-method -- the proxy calls it with its canvas
    HTMLCanvasElement.prototype.getContext = new Proxy(HTMLCanvasElement.prototype.getContext, {
      apply(original, canvas, parameters) {
        const context: unknown = Reflect.apply(original, canvas, parameters);
        if (
          context instanceof WebGL2RenderingContext &&
          !contexts.some((record) => record.context === context)
        ) {
          const record = { context, draws: 0 };
          const draw = context.drawElements.bind(context);
          context.drawElements = (...how) => {
            record.draws++;
            draw(...how);
          };
          contexts.push(record);
        }
        return context;
      },
    });
  });
}

/** Of every context made so far, in their order: whether it is free and how much it drew. */
export async function contextsOf(page: Page): Promise<{ lost: boolean; draws: number }[]> {
  return page.evaluate(() =>
    (window.contexts ?? []).map(({ context, draws }) => ({
      lost: context.isContextLost(),
      draws,
    })),
  );
}
