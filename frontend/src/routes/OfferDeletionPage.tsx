import { useCallback, useState } from "react";
import { Link } from "react-router";
import { deleteOffer } from "../offers/api";

type State = "ready" | "deleting" | "deleted" | "unknown" | "failed";

/**
 * The private deletion link of a nabídka k prodeji. The token sits after # in the
 * URL, so the browser never sends it to a server except in the deletion request.
 */
export function OfferDeletionPage() {
  const [token] = useState(() => window.location.hash.slice(1));
  const [state, setState] = useState<State>(token === "" ? "unknown" : "ready");

  const remove = useCallback(() => {
    setState("deleting");
    deleteOffer(token).then(
      (deleted) => setState(deleted ? "deleted" : "unknown"),
      () => setState("failed"),
    );
  }, [token]);

  return (
    <main className="mx-auto flex min-h-full max-w-xl flex-col justify-center gap-4 p-6">
      <h1 className="text-2xl font-semibold">Smazání nabídky k prodeji</h1>
      {(state === "ready" || state === "deleting") && (
        <>
          <p>Nabídka i všechny údaje v ní se smažou hned a natrvalo.</p>
          <button
            type="button"
            onClick={remove}
            disabled={state === "deleting"}
            className="flex min-h-11 items-center justify-center self-start rounded-full bg-ink px-6 font-medium text-paper disabled:opacity-40"
          >
            Smazat nabídku
          </button>
        </>
      )}
      <output>
        {state === "deleted" && "Nabídka je smazaná."}
        {state === "unknown" &&
          "Tento odkaz nepatří k žádné nabídce. Možná už byla smazaná, nebo je odkaz neúplný."}
        {state === "failed" && "Smazání se nepodařilo. Zkuste to prosím znovu."}
      </output>
      <Link to="/mapa" className="underline">
        Zpět na mapu
      </Link>
    </main>
  );
}
