import type { Map as MapLibreMap } from "maplibre-gl";
import { type ChangeEvent, type ReactNode, useCallback, useEffect, useState } from "react";
import { Link } from "react-router";
import { DATA_SOURCES, type DataSource } from "../dataSources";
import { type DatasetDates, fetchDatasets, formatDataDate } from "../datasets";
import {
  chooseBasemap,
  defaultChoice,
  type LayerChoice,
  type LayerInfo,
  layerVisibility,
  toggleOverlay,
} from "./layerChoice";
import type { MapLayerModule } from "./layers/types";

interface LayersControlProps {
  map: MapLibreMap;
  layers: readonly MapLayerModule[];
}

/** One button with the basemaps and the overlays, each with its source behind an ⓘ. */
export function LayersControl({ map, layers }: LayersControlProps) {
  const [open, setOpen] = useState(false);
  const [choice, setChoice] = useState<LayerChoice>(() => defaultChoice(layers));
  const [dates, setDates] = useState<DatasetDates>({});

  useEffect(() => {
    for (const [id, visibility] of Object.entries(layerVisibility(layers, choice))) {
      map.setLayoutProperty(id, "visibility", visibility);
    }
  }, [map, layers, choice]);

  useEffect(() => {
    if (!open) return undefined;
    const request = new AbortController();
    // Without dates the panel still works, it just shows none.
    fetchDatasets(request.signal).then(setDates, () => undefined);
    return () => request.abort();
  }, [open]);

  const toggleOpen = useCallback(() => setOpen((current) => !current), []);
  const change = useCallback((event: ChangeEvent<HTMLInputElement>) => {
    const { value, type } = event.currentTarget;
    setChoice((current) =>
      type === "radio" ? chooseBasemap(current, value) : toggleOverlay(current, value),
    );
  }, []);

  const choosable = layers.flatMap((module) =>
    module.info === undefined ? [] : [{ id: module.id, info: module.info }],
  );
  const basemaps = choosable.filter(({ info }) => info.group === "basemap");
  const overlays = choosable.filter(({ info }) => info.group === "overlay");

  return (
    <div className="flex flex-col">
      <button
        type="button"
        aria-expanded={open}
        aria-controls="layers-panel"
        onClick={toggleOpen}
        className="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-lg px-3 font-medium hover:bg-black/5"
      >
        Vrstvy
        <span aria-hidden="true">{open ? "−" : "+"}</span>
      </button>
      {open && (
        <div id="layers-panel" className="px-3 pb-2">
          <fieldset>
            <legend className="font-medium">Podkladová mapa</legend>
            {basemaps.map(({ id, info }) => (
              <LayerRow key={id} info={info} dates={dates}>
                <input
                  type="radio"
                  name="basemap"
                  value={id}
                  checked={choice.basemap === id}
                  onChange={change}
                  className="cursor-pointer"
                />
              </LayerRow>
            ))}
          </fieldset>
          <fieldset className="mt-3">
            <legend className="font-medium">Vrstvy</legend>
            {overlays.map(({ id, info }) => (
              <LayerRow key={id} info={info} dates={dates}>
                <input
                  type="checkbox"
                  value={id}
                  checked={choice.overlays.includes(id)}
                  onChange={change}
                  className="cursor-pointer"
                />
              </LayerRow>
            ))}
          </fieldset>
          <Link
            to="/zdroje-dat"
            className="mt-3 inline-flex min-h-11 cursor-pointer items-center underline hover:no-underline"
          >
            Zdroje dat
          </Link>
        </div>
      )}
    </div>
  );
}

interface LayerRowProps {
  info: LayerInfo;
  dates: DatasetDates;
  /** The radio button or checkbox that turns the layer on. */
  children: ReactNode;
}

function LayerRow({ info, dates, children }: LayerRowProps) {
  const [showInfo, setShowInfo] = useState(false);
  const toggleInfo = useCallback(() => setShowInfo((current) => !current), []);
  return (
    <div className="border-t border-black/10 first-of-type:border-t-0">
      <div className="flex items-center gap-2">
        <label className="flex min-h-11 flex-1 cursor-pointer items-center gap-2">
          {children}
          <span>
            {info.label}
            {info.hint !== undefined && (
              <span className="block text-sm text-black/60">{info.hint}</span>
            )}
          </span>
        </label>
        <button
          type="button"
          aria-expanded={showInfo}
          aria-label={`O vrstvě ${info.label}`}
          onClick={toggleInfo}
          className="size-11 cursor-pointer rounded-full text-lg hover:bg-black/5"
        >
          ⓘ
        </button>
      </div>
      {showInfo &&
        info.dataSources.map((id) => {
          const source: DataSource = DATA_SOURCES[id];
          const date = source.dataset === undefined ? undefined : dates[source.dataset]?.date;
          return (
            <dl key={id} className="pb-2 text-sm">
              <dt className="font-medium">Zdroj</dt>
              <dd>{source.publisher}</dd>
              <dt className="font-medium">Licence</dt>
              <dd>{source.licence}</dd>
              <dt className="font-medium">Stav dat</dt>
              <dd>
                {source.dataset === undefined
                  ? "Načítá se živě ze služby"
                  : date === undefined
                    ? "Zatím neimportováno"
                    : `k ${formatDataDate(date)}`}
              </dd>
              {source.note !== undefined && <dd className="mt-1 text-black/70">{source.note}</dd>}
            </dl>
          );
        })}
    </div>
  );
}
