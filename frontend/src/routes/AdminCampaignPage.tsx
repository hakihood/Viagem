import { useCallback, useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import {
  type CampaignDetail,
  downloadPdf,
  fetchCampaign,
  markContacted,
} from "../admin/campaignApi";
import { formatParcelCount, formatSubmittedAt } from "../admin/format";
import { ParcelList, Totals } from "../admin/Totals";
import { useAdminSession } from "../admin/useAdminSession";

const buttonClass =
  "flex min-h-11 items-center justify-center rounded-full bg-ink px-6 font-medium text-paper";

const CONTACTED = "Parcely bez stavu a se stavem zájem mají teď stav osloveno.";

/** One kampaň for the admin: its totals, its parcels and the message to copy or to print. */
export default function AdminCampaignPage() {
  const campaignId = Number(useParams()["id"]);
  const { session } = useAdminSession();
  const [campaign, setCampaign] = useState<CampaignDetail | "missing" | "failed" | null>(null);
  const loggedIn = session?.username != null;

  useEffect(() => {
    if (!loggedIn) return;
    fetchCampaign(campaignId).then(
      (loaded) => setCampaign(loaded ?? "missing"),
      () => setCampaign("failed"),
    );
  }, [campaignId, loggedIn]);

  if (session === null) return <p className="p-6">Načítám…</p>;

  return (
    <main className="mx-auto flex max-w-3xl flex-col gap-6 p-6">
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
    const run = async () => {
      try {
        await navigator.clipboard.writeText(campaign.message);
      } catch {
        // Browsers allow it only over HTTPS and on localhost.
        setResult("Zprávu se nepodařilo zkopírovat. Označte text a zkopírujte ho ručně.");
        return;
      }
      try {
        await markContacted(campaign.id, csrfToken);
        setResult(`Zpráva je zkopírovaná. ${CONTACTED}`);
      } catch {
        setResult("Zpráva je zkopírovaná, ale stav výkupu se nepodařilo změnit.");
      }
    };
    void run();
  }, [campaign, csrfToken]);

  const download = useCallback(() => {
    downloadPdf(campaign.id, csrfToken).then(
      () => setResult(`PDF je stažené. ${CONTACTED}`),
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
