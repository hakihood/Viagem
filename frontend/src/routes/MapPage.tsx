import { MapShell } from "../map/MapShell";
import { MapView } from "../map/MapView";

export default function MapPage() {
  return (
    <main>
      <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
      <MapShell map={<MapView />} />
    </main>
  );
}
