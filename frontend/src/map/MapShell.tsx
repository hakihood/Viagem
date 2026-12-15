import type { ReactNode } from "react";

interface MapShellProps {
  map: ReactNode;
  search?: ReactNode;
  controls?: ReactNode;
  sheet?: ReactNode;
}

/**
 * The full screen map layout with fixed slots, so features plug into a slot
 * instead of rearranging the screen: search on top, a control stack on the right
 * within thumb reach, and a bottom sheet for details.
 */
export function MapShell({ map, search, controls, sheet }: MapShellProps) {
  return (
    <div className="fixed inset-0 overflow-hidden">
      {map}
      <search
        aria-label="Hledání"
        className="pointer-events-none absolute inset-x-0 top-0 p-3 pt-[max(0.75rem,env(safe-area-inset-top))] *:pointer-events-auto"
      >
        {search}
      </search>
      <nav
        aria-label="Ovládání mapy"
        className="pointer-events-none absolute right-0 bottom-24 flex flex-col gap-2 p-3 *:pointer-events-auto"
      >
        {controls}
      </nav>
      {sheet !== undefined && (
        <section
          aria-label="Detail"
          className="absolute inset-x-0 bottom-0 max-h-[60%] overflow-y-auto rounded-t-2xl bg-white p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-lg"
        >
          {sheet}
        </section>
      )}
    </div>
  );
}
