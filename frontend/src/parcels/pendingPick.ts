/**
 * A pick made while the map still loads waits here and takes effect when the map is ready.
 * Only the latest early pick counts, as the user has moved on from the earlier ones.
 */
export function createPendingPick<Map, Pick>(apply: (map: Map, pick: Pick) => void) {
  let waiting: { pick: Pick } | null = null;
  return {
    pick(map: Map | null, pick: Pick): void {
      if (map === null) waiting = { pick };
      else apply(map, pick);
    },
    mapReady(map: Map): void {
      if (waiting === null) return;
      const { pick } = waiting;
      waiting = null;
      apply(map, pick);
    },
  };
}
