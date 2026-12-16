import { lazy, Suspense } from "react";
import { BrowserRouter, Route, Routes } from "react-router";
import { DataSourcesPage } from "./routes/DataSourcesPage";
import { LandingPage } from "./routes/LandingPage";
import { loadMapPage } from "./routes/loadMapPage";
import { NotFoundPage } from "./routes/NotFoundPage";
import { OfferDeletionPage } from "./routes/OfferDeletionPage";
import { PrivacyPage } from "./routes/PrivacyPage";

// The map page comes on its own, so the landing page does not run its code at start. A visit
// straight to the map asks for it before React renders, and the landing page fetches it ahead.
if (window.location.pathname.startsWith("/mapa")) void loadMapPage();
const MapPage = lazy(loadMapPage);

// The public never downloads the admin pages.
const AdminPage = lazy(async () => import("./routes/AdminPage"));
const AdminCampaignPage = lazy(async () => import("./routes/AdminCampaignPage"));
const AdminOfferPage = lazy(async () => import("./routes/AdminOfferPage"));

export function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<LandingPage />} />
        <Route
          path="/mapa"
          element={
            <Suspense>
              <MapPage />
            </Suspense>
          }
        />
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
