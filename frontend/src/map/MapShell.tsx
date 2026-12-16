import { type ReactNode, useCallback, useState } from "react";
import { leftPanelStartsOpen } from "./leftPanel";
import { RightPanelOpen } from "./rightPanel";
import { Link } from "react-router";

interface MapShellProps {
  map: ReactNode;
  search?: ReactNode;
  controls?: ReactNode;
  /** A short quiet message over the map, for example that a layer did not load. */
  notice?: ReactNode | undefined;
  /** The detail or the selection the current mode shows. */
  panel?: ReactNode | undefined;
  /** Changes when the panel shows something new, which opens the panel again. */
  panelKey?: string | undefined;
  /** Top centre, for example the zoom buttons. Hidden on phones, where the map is pinched. */
  zoom?: ReactNode | undefined;
  /** Top right, beside the right panel toggle, for example the admin links. */
  topRight?: ReactNode | undefined;
  /** Bottom centre, above the attribution, for example the admin's selection tools. */
  bottom?: ReactNode | undefined;
}

/**
 * The full screen map with a panel on each side, so features plug into a slot instead of
 * rearranging the screen: search and map controls on the left, the detail or selection on the
 * right. Both panels slide over the map, the right one covers the attribution while open.
 */
export function MapShell({
  map,
  search,
  controls,
  notice,
  panel,
  panelKey,
  zoom,
  topRight,
  bottom,
}: MapShellProps) {
  const hasLeft = search !== undefined || controls !== undefined;
  const [leftOpen, setLeftOpen] = useState(leftPanelStartsOpen);
  const [rightOpen, setRightOpen] = useState(true);
  // A new thing to show opens the panel, even after it was closed by hand.
  const [shownKey, setShownKey] = useState(panelKey);
  if (shownKey !== panelKey) {
    setShownKey(panelKey);
    setRightOpen(true);
  }
  const toggleLeft = useCallback(() => setLeftOpen((open) => !open), []);
  const toggleRight = useCallback(() => setRightOpen((open) => !open), []);
  const hasRight = panel !== undefined;
  const rightShown = hasRight && rightOpen;

  return (
    <div className="fixed inset-0 overflow-hidden">
      <RightPanelOpen value={rightShown}>{map}</RightPanelOpen>
      {notice !== undefined && (
        <div className="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center p-3 *:pointer-events-auto">
          {notice}
        </div>
      )}
      {zoom !== undefined && (
        <div className="absolute top-[max(0.75rem,env(safe-area-inset-top))] left-1/2 z-30 hidden -translate-x-1/2 sm:block">
          {zoom}
        </div>
      )}
      {topRight !== undefined && (
        <div
          className={`absolute top-[max(0.75rem,env(safe-area-inset-top))] z-30 ${hasRight ? "right-16" : "right-3"} ${leftOpen ? "max-md:hidden" : ""}`}
        >
          {topRight}
        </div>
      )}
      {bottom !== undefined && (
        <div
          className={`pointer-events-none absolute inset-x-0 bottom-[max(2.5rem,env(safe-area-inset-bottom))] z-30 flex justify-center px-3 *:pointer-events-auto ${hasLeft && leftOpen ? "md:pl-80" : ""} ${rightShown ? "md:pr-96" : ""}`}
        >
          {bottom}
        </div>
      )}
      {hasLeft && (
        <>
          <aside
            aria-label="Hledání a vrstvy"
            inert={!leftOpen}
            className={`absolute inset-y-0 left-0 z-10 flex w-80 max-w-[85vw] flex-col gap-3 overflow-y-auto bg-white p-3 shadow-lg transition-transform duration-200 ${leftOpen ? "translate-x-0" : "-translate-x-full"}`}
          >
            <header className="flex min-h-11 items-center pr-14">
              <Link
                to="/"
                className="cursor-pointer rounded-lg px-2 py-2 font-medium hover:bg-black/5"
              >
                ← Úvod
              </Link>
            </header>
            <search aria-label="Hledání" className="flex flex-col gap-3">
              {search}
            </search>
            <nav aria-label="Ovládání mapy" className="flex flex-col gap-2">
              {controls}
            </nav>
          </aside>
          <PanelToggle
            side="left"
            open={leftOpen}
            label={leftOpen ? "Skrýt levý panel" : "Ukázat levý panel"}
            onClick={toggleLeft}
          />
        </>
      )}
      {hasRight && (
        <>
          <section
            aria-label="Detail"
            inert={!rightShown}
            className={`absolute inset-y-0 right-0 z-20 w-full overflow-y-auto bg-white p-4 pt-16 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-lg transition-transform duration-200 md:w-96 ${rightShown ? "translate-x-0" : "translate-x-full"}`}
          >
            {panel}
          </section>
          <PanelToggle
            side="right"
            open={rightShown}
            label={rightShown ? "Skrýt pravý panel" : "Ukázat pravý panel"}
            onClick={toggleRight}
          />
        </>
      )}
    </div>
  );
}

interface PanelToggleProps {
  side: "left" | "right";
  open: boolean;
  label: string;
  onClick: () => void;
}

/** A sidebar icon: a rounded square with a bar on the panel's side. */
function PanelToggle({ side, open, label, onClick }: PanelToggleProps) {
  const left = side === "left";
  return (
    <button
      type="button"
      aria-label={label}
      aria-expanded={open}
      onClick={onClick}
      className={`absolute top-[max(0.75rem,env(safe-area-inset-top))] z-30 flex size-11 cursor-pointer items-center justify-center rounded-xl bg-white shadow-lg transition-[left] duration-200 hover:bg-neutral-100 ${left ? (open ? "left-[calc(min(20rem,85vw)-3.5rem)]" : "left-3") : "right-3"}`}
    >
      <svg
        viewBox="0 0 24 24"
        className="size-6"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
        aria-hidden="true"
      >
        <rect x="3" y="4" width="18" height="16" rx="3" />
        <path d={left ? "M9 4v16" : "M15 4v16"} />
      </svg>
    </button>
  );
}
