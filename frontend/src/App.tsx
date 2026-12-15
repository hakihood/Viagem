import { lazy, Suspense } from "react";
import { BrowserRouter, Route, Routes } from "react-router";
import { DataSourcesPage } from "./routes/DataSourcesPage";
import { LandingPage } from "./routes/LandingPage";
import { NotFoundPage } from "./routes/NotFoundPage";

// MapLibre is heavy, so the map route loads it only when it is opened.
const MapPage = lazy(async () => import("./routes/MapPage"));

export function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<LandingPage />} />
        <Route
          path="/mapa"
          element={
            <Suspense fallback={<p className="p-4">Načítám mapu…</p>}>
              <MapPage />
            </Suspense>
          }
        />
        <Route path="/zdroje-dat" element={<DataSourcesPage />} />
        <Route path="*" element={<NotFoundPage />} />
      </Routes>
    </BrowserRouter>
  );
}
