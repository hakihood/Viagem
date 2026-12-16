import { type ChangeEvent, type FormEvent, useCallback, useEffect, useState } from "react";
import { buttonClass, MapIcon } from "../ui/Button";
import { Link } from "react-router";
import { deleteOfferAsAdmin, fetchOffers, logIn, type OfferSummary } from "../admin/api";
import { type CampaignSummary, deleteCampaign, fetchCampaigns } from "../admin/campaignApi";
import { formatArea, formatParcelCount, formatSubmittedAt } from "../admin/format";
import { AdminLinksFor } from "../admin/AdminLinks";
import { useAdminSession } from "../admin/useAdminSession";

/** The admin's entry: the login form, or once logged in the dashboard. */
export default function AdminPage() {
  const { session, reload } = useAdminSession();

  if (session === null) return <p className="p-6">Načítám…</p>;

  return (
    <main className="mx-auto flex max-w-3xl flex-col gap-6 p-6">
      {session.username === null || session.csrfToken === null ? (
        // Without the admin's links: logged out they only lead to this page.
        <LoginForm demo={session.demoCredentials} onLoggedIn={reload} />
      ) : (
        <>
          <AdminLinksFor session={session} reload={reload} className="justify-end" />
          <Dashboard username={session.username} csrfToken={session.csrfToken} />
        </>
      )}
    </main>
  );
}

function LoginForm({
  demo,
  onLoggedIn,
}: {
  demo: { username: string; password: string } | null;
  onLoggedIn: () => void;
}) {
  const [credentials, setCredentials] = useState({
    username: "",
    password: "",
  });
  const [error, setError] = useState<string | null>(null);

  const change = useCallback((event: ChangeEvent<HTMLInputElement>) => {
    const { name, value } = event.target;
    setCredentials((current) => ({ ...current, [name]: value }));
  }, []);

  const submit = useCallback(
    (event: FormEvent) => {
      event.preventDefault();
      logIn(credentials.username, credentials.password).then(
        (csrfToken) => {
          if (csrfToken === null) setError("Jméno nebo heslo nesouhlasí.");
          else onLoggedIn();
        },
        () => setError("Přihlášení se nepodařilo. Zkuste to prosím znovu."),
      );
    },
    [credentials, onLoggedIn],
  );

  return (
    <>
      <h1 className="text-2xl font-semibold">Přihlášení pro Viagem</h1>
      {demo !== null && (
        <p className="rounded-lg bg-black/5 p-3">
          Ukázkový režim: přihlaste se jménem <strong>{demo.username}</strong> a heslem{" "}
          <strong>{demo.password}</strong>.
        </p>
      )}
      <form onSubmit={submit} className="flex max-w-sm flex-col gap-3">
        <label className="flex flex-col gap-1">
          Jméno
          <input
            name="username"
            value={credentials.username}
            onChange={change}
            autoComplete="username"
            required
            className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
          />
        </label>
        <label className="flex flex-col gap-1">
          Heslo
          <input
            name="password"
            type="password"
            value={credentials.password}
            onChange={change}
            autoComplete="current-password"
            required
            className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
          />
        </label>
        {error !== null && (
          <p role="alert" className="text-red-700">
            {error}
          </p>
        )}
        <button type="submit" className={buttonClass("primary")}>
          Přihlásit
        </button>
      </form>
    </>
  );
}

function Dashboard({ username, csrfToken }: { username: string; csrfToken: string }) {
  const [offers, setOffers] = useState<OfferSummary[] | null>(null);
  const [failed, setFailed] = useState(false);

  const loadOffers = useCallback(() => {
    fetchOffers().then(setOffers, () => setFailed(true));
  }, []);

  useEffect(loadOffers, [loadOffers]);

  return (
    <>
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">Nabídky k prodeji</h1>
        <div className="flex items-center gap-2">
          <span className="text-sm text-black/60">{username}</span>
        </div>
      </header>
      {failed && <p>Nabídky se nepodařilo načíst.</p>}
      {offers === null && !failed && <p>Načítám nabídky…</p>}
      {offers?.length === 0 && <p>Zatím nepřišla žádná nabídka.</p>}
      {offers !== null && offers.length > 0 && (
        <ul aria-label="Nabídky" className="flex flex-col gap-2">
          {offers.map((offer) => (
            <li key={offer.id} className="flex items-stretch gap-2">
              <Link
                to={`/admin/nabidky/${offer.id}`}
                className="flex min-h-11 flex-1 flex-col rounded-lg bg-white p-3 shadow-sm hover:bg-black/5"
              >
                <span className="font-semibold">{offer.name}</span>
                <span className="text-sm">
                  {formatSubmittedAt(offer.submittedAt)} · {offer.parcelCount}{" "}
                  {offer.parcelCount === 1 ? "parcela" : "parcel"} · {formatArea(offer.area)}
                </span>
                <span className="text-sm text-black/60">
                  {[offer.email, offer.phone].filter((value) => value !== null).join(", ")}
                </span>
              </Link>
              <DeleteButton
                question="Smazat nabídku natrvalo?"
                label={`Smazat nabídku ${offer.name}`}
                remove={deleteOfferAsAdmin}
                id={offer.id}
                csrfToken={csrfToken}
                onDeleted={loadOffers}
              />
            </li>
          ))}
        </ul>
      )}
      <CampaignList csrfToken={csrfToken} />
      <Link to="/mapa" className={buttonClass("secondary", "self-start")}>
        <MapIcon />
        Mapa
      </Link>
    </>
  );
}

/** A small "Smazat" button that asks first, deletes, and then lets the list reload. */
function DeleteButton({
  question,
  label,
  remove,
  id,
  csrfToken,
  onDeleted,
}: {
  question: string;
  label: string;
  remove: (id: number, csrfToken: string) => Promise<void>;
  id: number;
  csrfToken: string;
  onDeleted: () => void;
}) {
  const [failed, setFailed] = useState(false);

  const ask = useCallback(() => {
    // oxlint-disable-next-line no-alert
    if (!window.confirm(question)) return;
    remove(id, csrfToken).then(
      () => {
        setFailed(false);
        onDeleted();
      },
      () => setFailed(true),
    );
  }, [question, remove, id, csrfToken, onDeleted]);

  return (
    <button
      type="button"
      aria-label={label}
      onClick={ask}
      className={buttonClass("danger", "shrink-0 self-center")}
    >
      {failed ? "Nepodařilo se" : "Smazat"}
    </button>
  );
}

function CampaignList({ csrfToken }: { csrfToken: string }) {
  const [campaigns, setCampaigns] = useState<CampaignSummary[] | "failed" | null>(null);

  const load = useCallback(() => {
    fetchCampaigns().then(setCampaigns, () => setCampaigns("failed"));
  }, []);

  useEffect(load, [load]);

  return (
    <section aria-labelledby="campaigns" className="flex flex-col gap-2">
      <h2 id="campaigns" className="text-2xl font-semibold">
        Kampaně
      </h2>
      {campaigns === null && <p>Načítám kampaně…</p>}
      {campaigns === "failed" && <p>Kampaně se nepodařilo načíst.</p>}
      {Array.isArray(campaigns) &&
        (campaigns.length === 0 ? (
          <p>Zatím žádná není. Parcely pro kampaň vyberete na mapě.</p>
        ) : (
          <ul aria-label="Kampaně" className="flex flex-col gap-2">
            {campaigns.map((campaign) => (
              <li key={campaign.id} className="flex items-stretch gap-2">
                <Link
                  to={`/admin/kampane/${campaign.id}`}
                  className="flex min-h-11 flex-1 flex-col rounded-lg bg-white p-3 shadow-sm hover:bg-black/5"
                >
                  <span className="font-semibold">{campaign.cadastralAreas.join(", ")}</span>
                  <span className="text-sm">
                    {formatSubmittedAt(campaign.createdAt)} · {formatParcelCount(campaign.count)} ·{" "}
                    {formatArea(campaign.area)}
                  </span>
                </Link>
                <DeleteButton
                  question="Smazat kampaň natrvalo?"
                  label={`Smazat kampaň ${campaign.cadastralAreas.join(", ")}`}
                  remove={deleteCampaign}
                  id={campaign.id}
                  csrfToken={csrfToken}
                  onDeleted={load}
                />
              </li>
            ))}
          </ul>
        ))}
    </section>
  );
}
