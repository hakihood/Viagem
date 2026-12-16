import { useCallback, useEffect, useState } from "react";
import { Link, useNavigate, useParams } from "react-router";
import {
  type CampaignDetail,
  deleteCampaign,
  downloadPdf,
  fetchCampaign,
} from "../admin/campaignApi";
import { formatParcelCount, formatSubmittedAt } from "../admin/format";
import { ParcelList, Totals } from "../admin/Totals";
import { AdminLinksFor } from "../admin/AdminLinks";
import { useAdminSession } from "../admin/useAdminSession";

const buttonClass =
  "flex min-h-11 items-center justify-center rounded-full bg-ink px-6 font-medium text-paper";

/** One kampaň for the admin: its totals, its parcels and the message to copy or to print. */
export default function AdminCampaignPage() {
  const campaignId = Number(useParams()["id"]);
  const { session, reload } = useAdminSession();
  const navigate = useNavigate();
  const [campaign, setCampaign] = useState<CampaignDetail | "missing" | "failed" | null>(null);
  const loggedIn = session?.username != null;

  useEffect(() => {
    if (!loggedIn) return;
    fetchCampaign(campaignId).then(
      (loaded) => setCampaign(loaded ?? "missing"),
      () => setCampaign("failed"),
    );
  }, [campaignId, loggedIn]);

  const remove = useCallback(() => {
    // oxlint-disable-next-line no-alert
    if (!window.confirm("Smazat kampaň natrvalo?")) return;
    void deleteCampaign(campaignId, session?.csrfToken ?? "").then(() => navigate("/admin"));
  }, [campaignId, session, navigate]);

  if (session === null) return <p className="p-6">Načítám…</p>;

  return (
    <main className="mx-auto flex max-w-3xl flex-col gap-6 p-6">
      <AdminLinksFor tone="page" session={session} reload={reload} className="justify-end" />
      <h1 className="text-2xl font-semibold">Kampaň</h1>
      {!loggedIn && <p>Kampaně vidí jen přihlášený admin.</p>}
      {loggedIn && campaign === null && <p>Načítám kampaň…</p>}
      {campaign === "missing" && <p>Tato kampaň neexistuje.</p>}
      {campaign === "failed" && <p>Kampaň se nepodařilo načíst.</p>}
      {campaign !== null && typeof campaign === "object" && (
        <>
          <p>
            Vytvořená {formatSubmittedAt(campaign.createdAt)}, {formatParcelCount(campaign.count)}
            {campaign.cancelled > 0 &&
              `. Některé parcely katastr mezitím zrušil (počet ${campaign.cancelled}), ve zprávě nejsou`}
            .
          </p>
          <Totals totals={campaign} />
          <Message campaign={campaign} csrfToken={session.csrfToken ?? ""} />
          <section aria-labelledby="campaign-parcels" className="flex flex-col gap-2">
            <h2 id="campaign-parcels" className="text-xl font-semibold">
              Parcely
            </h2>
            <ParcelList parcels={campaign.parcels} count={campaign.count} />
          </section>
          <button
            type="button"
            onClick={remove}
            className="min-h-11 self-start px-4 text-red-700 underline"
          >
            Smazat kampaň
          </button>
        </>
      )}
      <nav className="flex gap-6">
        <Link to="/admin" className="underline">
          Administrace
        </Link>
        <Link to="/mapa" className="underline">
          Mapa
        </Link>
      </nav>
    </main>
  );
}

function Message({ campaign, csrfToken }: { campaign: CampaignDetail; csrfToken: string }) {
  const [result, setResult] = useState<string | null>(null);

  const copy = useCallback(() => {
    navigator.clipboard.writeText(campaign.message).then(
      () => setResult("Zpráva je zkopírovaná."),
      // Browsers allow it only over HTTPS and on localhost.
      () => setResult("Zprávu se nepodařilo zkopírovat. Označte text a zkopírujte ho ručně."),
    );
  }, [campaign]);

  const download = useCallback(() => {
    downloadPdf(campaign.id, csrfToken).then(
      () => setResult("PDF je stažené."),
      () => setResult("PDF se nepodařilo stáhnout."),
    );
  }, [campaign, csrfToken]);

  return (
    <section aria-labelledby="campaign-message" className="flex flex-col gap-3">
      <h2 id="campaign-message" className="text-xl font-semibold">
        Zpráva
      </h2>
      <p
        data-testid="message"
        className="max-h-[60vh] overflow-y-auto rounded-lg bg-white p-4 whitespace-pre-line shadow-sm"
      >
        {campaign.message}
      </p>
      <div className="flex flex-wrap gap-2">
        <button type="button" onClick={copy} className={buttonClass}>
          Zkopírovat zprávu
        </button>
        <button type="button" onClick={download} className={buttonClass}>
          Stáhnout PDF
        </button>
      </div>
      <output>{result}</output>
    </section>
  );
}
