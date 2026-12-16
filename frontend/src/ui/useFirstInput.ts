import { useSyncExternalStore } from "react";

/** What tells a person is on the page. */
const FIRST_INPUT = [
  "pointermove",
  "pointerdown",
  "touchstart",
  "wheel",
  "scroll",
  "keydown",
] as const;

/*
 * Listening starts as soon as the app's own module runs, not when a page mounts. A page that
 * comes in its own file mounts later, and a move of the mouse while it loads would be missed,
 * so the work waiting for it would wait for a second move.
 */
let seen = false;
const listeners = new Set<() => void>();

function see() {
  if (seen) return;
  seen = true;
  for (const type of FIRST_INPUT) window.removeEventListener(type, see);
  for (const listener of listeners) listener();
}

if (typeof window !== "undefined")
  for (const type of FIRST_INPUT) window.addEventListener(type, see, { passive: true });

function subscribe(listener: () => void): () => void {
  listeners.add(listener);
  return () => listeners.delete(listener);
}

/**
 * True once a person shows up on the page: a move of the mouse, a touch, a scroll or a key.
 * Heavy work that holds up the main thread waits for it, so the page stays light until it is used.
 */
export function useFirstInput(already = false): boolean {
  const input = useSyncExternalStore(subscribe, () => seen);
  return already || input;
}
