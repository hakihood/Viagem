import { type ReactNode, useMemo, useState } from "react";
import { MapShell } from "../map/MapShell";
import { MapView } from "../map/MapView";
import type { SheetControls } from "../map/layers/types";

export default function MapPage() {
  const [sheetContent, setSheetContent] = useState<ReactNode>(null);
  // Stable controls, so the map's click routing is built once.
  const sheet = useMemo<SheetControls>(
    () => ({
      open: (content) => setSheetContent(content),
      close: () => setSheetContent(null),
    }),
    [],
  );

  return (
    <main>
      <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
      <MapShell
        map={<MapView sheet={sheet} />}
        sheet={sheetContent === null ? undefined : sheetContent}
      />
    </main>
  );
}
