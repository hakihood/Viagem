import { createContext } from "react";

/** Whether the right panel is open, which MapShell tells the map it lays the panel over. */
export const RightPanelOpen = createContext(false);

/**
 * How much of the map the open right panel covers, in pixels: md:w-96 as MapShell draws it.
 * On a phone it covers the whole map, so there is nothing beside it to move the map into.
 */
export function rightPanelWidth(): number {
  return window.matchMedia("(min-width: 768px)").matches ? 384 : 0;
}
