import type { ReactNode } from "react";

interface MapShellProps {
  map: ReactNode;
  search?: ReactNode;
  controls?: ReactNode;
  /** A short quiet message over the map, for example that a layer did not load. */
  notice?: ReactNode;
  sheet?: ReactNode;
}

/**
 * The full screen map layout with fixed slots, so features plug into a slot
 * instead of rearranging the screen: search on top, a control stack on the right
 * within thumb reach, and a bottom sheet for details. The controls sit right above the
 * sheet while it is open.
 */
export function MapShell({ map, search, controls, notice, sheet }: MapShellProps) {
  return (
    <div className="fixed inset-0 overflow-hidden">
      {map}
      <search
        aria-label="Hledání"
        className="pointer-events-none absolute inset-x-0 top-0 p-3 pt-[max(0.75rem,env(safe-area-inset-top))] *:pointer-events-auto"
      >
        {search}
      </search>
      {/* The controls and the notice ride on top of the sheet, so it never covers them. */}
      <div className="pointer-events-none absolute inset-x-0 bottom-0 flex max-h-full flex-col">
        <div
          className={`flex items-end justify-between gap-2 p-3 ${sheet === undefined ? "mb-21" : ""}`}
        >
          <div className="min-w-0 *:pointer-events-auto">{notice}</div>
          <nav aria-label="Ovládání mapy" className="flex flex-col gap-2 *:pointer-events-auto">
            {controls}
          </nav>
        </div>
        {sheet !== undefined && (
          <section
            aria-label="Detail"
            className="pointer-events-auto max-h-[60vh] overflow-y-auto rounded-t-2xl bg-white p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-lg"
          >
            {sheet}
          </section>
        )}
      </div>
    </div>
  );
}
