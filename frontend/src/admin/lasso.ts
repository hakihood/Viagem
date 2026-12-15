import type { Map as MapLibreMap } from "maplibre-gl";
import type { LassoPoint } from "./campaignApi";

const SVG = "http://www.w3.org/2000/svg";

/** A new point of the line only this many pixels from the last one. */
const STEP = 4;

/**
 * Lets the admin draw one line around parcels with a mouse, a finger or a pen. Drawing only
 * adds points to one SVG line over the map, so it never renders React or the map, and which
 * parcels are inside is the server's work.
 *
 * @param onDrawn gets the line as [longitude, latitude] once, when the pointer lifts
 * @returns a function that ends the drawing and frees the map
 */
export function drawLasso(map: MapLibreMap, onDrawn: (lasso: LassoPoint[]) => void): () => void {
  const overlay = document.createElementNS(SVG, "svg");
  overlay.dataset["testid"] = "lasso";
  overlay.setAttribute("class", "absolute inset-0 z-1 size-full cursor-crosshair touch-none");
  const line = document.createElementNS(SVG, "polygon");
  line.setAttribute("class", "fill-blue-700/20 stroke-blue-700 stroke-2");
  overlay.append(line);
  map.getContainer().append(overlay);

  let points: [number, number][] = [];
  const add = (event: PointerEvent) => {
    const box = overlay.getBoundingClientRect();
    const x = event.clientX - box.left;
    const y = event.clientY - box.top;
    const last = points.at(-1);
    if (last !== undefined && Math.hypot(x - last[0], y - last[1]) < STEP) return;
    points.push([x, y]);
    const point = overlay.createSVGPoint();
    point.x = x;
    point.y = y;
    line.points.appendItem(point);
  };
  const restart = () => {
    points = [];
    line.points.clear();
  };

  overlay.addEventListener("pointerdown", (event) => {
    if (!event.isPrimary) return;
    overlay.setPointerCapture(event.pointerId);
    restart();
    add(event);
  });
  overlay.addEventListener("pointermove", (event) => {
    if (event.isPrimary && points.length > 0) add(event);
  });
  overlay.addEventListener("pointercancel", restart);
  overlay.addEventListener("pointerup", (event) => {
    if (!event.isPrimary) return;
    // A mere tap draws nothing, the lasso waits for a line.
    if (points.length < 3) restart();
    else
      onDrawn(
        points.map((point) => {
          const { lng, lat } = map.unproject(point);
          return [lng, lat];
        }),
      );
  });

  return () => overlay.remove();
}
