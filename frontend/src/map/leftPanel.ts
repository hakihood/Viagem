/** Wide screens start with the left panel open, phones with the map alone. */
export function leftPanelStartsOpen(): boolean {
  return typeof window.matchMedia === "function" && window.matchMedia("(min-width: 768px)").matches;
}

/** Room kept around the okres when the map fits it, in pixels. */
const MARGIN = 24;

/**
 * Padding for fitting the okres into the part of the map that is not under the left panel,
 * which is w-80 (320 px) and at most 85 % of the screen, as MapShell draws it.
 */
export function fitPadding(): { top: number; right: number; bottom: number; left: number } {
  const panel = leftPanelStartsOpen() ? Math.min(320, window.innerWidth * 0.85) : 0;
  return { top: MARGIN, right: MARGIN, bottom: MARGIN, left: panel + MARGIN };
}
