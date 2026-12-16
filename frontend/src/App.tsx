import { lazy, Suspense } from "react";
import { BrowserRouter, Route, Routes } from "react-router";
import { DataSourcesPage } from "./routes/DataSourcesPage";
import { LandingPage } from "./routes/LandingPage";
// The map page itself is small and comes with the app, so its controls paint at once.
// MapLibre, which is most of its weight, it loads on its own after the first paint.
import MapPage from "./routes/MapPage";
import { NotFoundPage } from "./routes/NotFoundPage";
import { OfferDeletionPage } from "./routes/OfferDeletionPage";
import { PrivacyPage } from "./routes/PrivacyPage";

// The public never downloads the admin pages.
const AdminPage = lazy(async () => import("./routes/AdminPage"));
const AdminCampaignPage = lazy(async () => import("./routes/AdminCampaignPage"));
const AdminOfferPage = lazy(async () => import("./routes/AdminOfferPage"));

export function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<LandingPage />} />
        <Route path="/mapa" element={<MapPage />} />
        <Route path="/zdroje-dat" element={<DataSourcesPage />} />
        <Route path="/nabidka/smazani" element={<OfferDeletionPage />} />
        <Route path="/ochrana-osobnich-udaju" element={<PrivacyPage />} />
        <Route
          path="/admin"
          element={
            <Suspense fallback={<p className="p-6">Načítám…</p>}>
              <AdminPage />
            </Suspense>
          }
        />
        <Route
          path="/admin/kampane/:id"
          element={
            <Suspense fallback={<p className="p-6">Načítám…</p>}>
              <AdminCampaignPage />
            </Suspense>
          }
        />
        <Route
          path="/admin/nabidky/:id"
          element={
            <Suspense fallback={<p className="p-4">Načítám mapu…</p>}>
              <AdminOfferPage />
            </Suspense>
          }
        />
        <Route path="*" element={<NotFoundPage />} />
      </Routes>
    </BrowserRouter>
  );
}
