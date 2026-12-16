import type { Map as MapLibreMap } from "maplibre-gl";
import {
  type ChangeEvent,
  type FormEvent,
  type MouseEvent,
  useCallback,
  useEffect,
  useMemo,
  useState,
} from "react";
import type { ParcelChooser } from "../map/mapMode";
import { search, type SearchResult } from "./api";
import { createPendingPick } from "./pendingPick";

/** Waits this long after the last key before asking, so fast typing sends one request. */
const DEBOUNCE_MS = 150;

const TYPE_LABEL: Record<SearchResult["type"], string> = {
  parcel: "Parcela",
  municipality: "Obec",
  address: "Adresa",
};

interface SearchBoxProps {
  /** Null while MapLibre still loads. The field shows anyway, a pick waits for the map. */
  map: MapLibreMap | null;
  /** Decides by the map's mode what picking a parcel means. */
  chooser: ParcelChooser;
}

/**
 * One search field for a parcel within a katastrální území ("Jičín st. 11/4"), an obec
 * or an address, with suggestions as buttons below it while typing. Enter picks the first.
 */
export function SearchBox({ map, chooser }: SearchBoxProps) {
  const [query, setQuery] = useState("");
  const [suggestions, setSuggestions] = useState<SearchResult[]>([]);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    const trimmed = query.trim();
    if (trimmed === "") return undefined;
    const request = new AbortController();
    const timer = setTimeout(() => {
      search(trimmed, request.signal).then(setSuggestions, () => {
        // A failed or replaced request leaves the previous suggestions in place.
      });
    }, DEBOUNCE_MS);
    return () => {
      clearTimeout(timer);
      request.abort();
    };
  }, [query]);

  const results = useMemo(() => (query.trim() === "" ? [] : suggestions), [query, suggestions]);

  const [picks] = useState(() =>
    createPendingPick<MapLibreMap, { result: SearchResult; chooser: ParcelChooser }>(
      (readyMap, { result, chooser: pickChooser }) => {
        readyMap.fitBounds(result.bounds, { maxZoom: 18, padding: 48 });
        if (result.parcelId === null) pickChooser.chooseNothing();
        else pickChooser.choose({ id: result.parcelId }, "search");
      },
    ),
  );

  useEffect(() => {
    if (map !== null) picks.mapReady(map);
  }, [map, picks]);

  const pick = useCallback(
    (result: SearchResult) => {
      setOpen(false);
      setQuery(result.label);
      picks.pick(map, { result, chooser });
    },
    [map, picks, chooser],
  );

  const onChange = useCallback((event: ChangeEvent<HTMLInputElement>) => {
    setQuery(event.target.value);
    setOpen(true);
  }, []);

  const onSubmit = useCallback(
    (event: FormEvent) => {
      event.preventDefault();
      const [first] = results;
      if (first !== undefined) pick(first);
    },
    [results, pick],
  );

  const onPick = useCallback(
    (event: MouseEvent<HTMLButtonElement>) => {
      const result = results[Number(event.currentTarget.dataset["index"])];
      if (result !== undefined) pick(result);
    },
    [results, pick],
  );

  return (
    <form onSubmit={onSubmit} className="relative w-full">
      <input
        type="search"
        aria-label="Hledat parcelu, obec nebo adresu"
        placeholder="Parcela, obec nebo adresa"
        autoComplete="off"
        enterKeyHint="search"
        value={query}
        onChange={onChange}
        className="min-h-11 w-full rounded-lg border border-black/20 bg-white px-3 text-base outline-none hover:border-black/40 focus:ring-2 focus:ring-ink"
      />
      {open && results.length > 0 && (
        <ul
          aria-label="Návrhy"
          className="absolute inset-x-0 top-full z-10 mt-1 overflow-hidden rounded-lg border border-black/15 bg-white shadow-lg"
        >
          {results.map((result, index) => (
            <li key={`${result.type}-${result.label}-${result.context}`}>
              <button
                type="button"
                data-index={index}
                onClick={onPick}
                className="flex min-h-11 w-full cursor-pointer flex-col justify-center px-3 py-2 text-left hover:bg-black/5 focus:bg-black/5"
              >
                <span className="font-medium">{result.label}</span>
                <span className="text-sm text-black/60">
                  {TYPE_LABEL[result.type]}, {result.context}
                </span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </form>
  );
}
