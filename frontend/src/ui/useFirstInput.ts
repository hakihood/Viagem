import { useEffect, useState } from "react";

/** What tells a person is on the page. */
const FIRST_INPUT = [
  "pointermove",
  "pointerdown",
  "touchstart",
  "wheel",
  "scroll",
  "keydown",
] as const;

/**
 * True once a person shows up on the page: a move of the mouse, a touch, a scroll or a key.
 * Heavy work that holds up the main thread waits for it, so the page stays light until it is used.
 */
export function useFirstInput(already = false): boolean {
  const [seen, setSeen] = useState(already);
  useEffect(() => {
    if (seen) return undefined;
    const see = () => setSeen(true);
    for (const type of FIRST_INPUT)
      window.addEventListener(type, see, { once: true, passive: true });
    return () => {
      for (const type of FIRST_INPUT) window.removeEventListener(type, see);
    };
  }, [seen]);
  return seen;
}
