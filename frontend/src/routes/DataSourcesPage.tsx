import { useEffect, useState } from "react";
import { Link } from "react-router";
import { DATA_SOURCES, type DataSource } from "../dataSources";
import { type DatasetDates, fetchDatasets, formatDataDate } from "../datasets";

const sources: readonly DataSource[] = Object.values(DATA_SOURCES);

/** "Zdroje dat": every dataset the app shows, with its source, licence and date. */
export function DataSourcesPage() {
  const [dates, setDates] = useState<DatasetDates>({});

  useEffect(() => {
    const request = new AbortController();
    // Without dates the page still lists every source.
    fetchDatasets(request.signal).then(setDates, () => undefined);
    return () => request.abort();
  }, []);

  return (
    <main className="mx-auto max-w-2xl p-6">
      <h1 className="text-3xl font-semibold">Zdroje dat</h1>
      <p className="mt-2">Odkud pochází každý údaj na mapě a pod jakou licencí ho ukazujeme.</p>
      {sources.map((source) => {
        const date = source.dataset === undefined ? undefined : dates[source.dataset]?.date;
        return (
          <section key={source.title} className="mt-6 border-t border-black/10 pt-4">
            <h2 className="text-xl font-medium">{source.title}</h2>
            <dl className="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
              <dt className="font-medium">Zdroj</dt>
              <dd>{source.publisher}</dd>
              <dt className="font-medium">Adresa</dt>
              <dd className="break-all">
                <a href={source.url} className="underline">
                  {source.url}
                </a>
              </dd>
              <dt className="font-medium">Licence</dt>
              <dd>{source.licence}</dd>
              <dt className="font-medium">Uvádíme</dt>
              <dd>{source.attribution}</dd>
              {source.dataset !== undefined && (
                <>
                  <dt className="font-medium">Stav dat</dt>
                  <dd>
                    {date === undefined ? "Zatím neimportováno" : `k ${formatDataDate(date)}`}
                  </dd>
                </>
              )}
            </dl>
            {source.note !== undefined && <p className="mt-2 text-black/70">{source.note}</p>}
          </section>
        );
      })}
      <Link to="/mapa" className="mt-8 inline-flex min-h-11 items-center underline">
        Zpět na mapu
      </Link>
    </main>
  );
}
