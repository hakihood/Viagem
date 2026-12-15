import type { Bounds } from "../parcels/api";
import { type Land, loadLand } from "./land";

/** What the worker answers: the land, or null when it cannot be loaded. */
export type LandAnswer = Land | null;

// Decoding the images and building the surface would hold up scrolling on the main thread.
self.addEventListener("message", (event: MessageEvent<Bounds>) => {
  loadLand(event.data).then(
    (land) => {
      const { surface, mosaic } = land;
      self.postMessage(land satisfies LandAnswer, {
        transfer: [
          ...Object.values(surface).map((array: Float32Array<ArrayBuffer>) => array.buffer),
          mosaic.data.buffer,
        ],
      });
    },
    // oxlint-disable-next-line unicorn/require-post-message-target-origin -- a worker has no origin
    () => self.postMessage(null satisfies LandAnswer),
  );
});
