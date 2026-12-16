import { useEffect, useState, useSyncExternalStore } from "react";
import {
  EMPTY_SELECTION,
  type OfferSelection,
  setShare,
  toggleParcel,
} from "../offers/offerSelection";

/** How a parcel was chosen. A map tap may remove a parcel from a selection, the others only add. */
export type ChooseSource = "map" | "search" | "url";

/** A chosen parcel. The map tap knows its number and výměra from the tile, the others do not. */
export interface ChosenParcel {
  id: number;
  /** Null in far tiles, which leave the number out (ADR 0009). */
  number?: string | null;
  area?: number;
}

/** What the map screen is doing. Exactly one mode at a time. */
export type MapMode =
  | { kind: "browse"; parcel: { id: number; zoomTo: boolean } | null }
  | { kind: "offer"; selection: OfferSelection; sent: boolean }
  | { kind: "campaignSelection" };

const BROWSE: MapMode = { kind: "browse", parcel: null };

/** What a choice means on the map. Must keep its identity, so the click routing is built once. */
export interface ParcelChooser {
  choose: (parcel: ChosenParcel, source: ChooseSource, options?: { zoomTo?: boolean }) => void;
  /** A tap on no parcel, or a search result that is not a parcel. */
  chooseNothing: () => void;
}

/** The admin's selection, which lives in its own lazy chunk and registers here. */
export interface CampaignPicks {
  add: (id: number) => void;
  toggle: (id: number) => void;
}

interface Ports {
  /** Number and výměra of a parcel chosen without them, as from search. */
  parcelFacts: (id: number) => Promise<{ number: string; area: number }>;
}

export interface MapModeStore extends ParcelChooser {
  getMode: () => MapMode;
  subscribe: (listener: () => void) => () => void;
  /** A logout ends the admin's selection, while an offer in progress stays. */
  setAdmin: (admin: boolean) => void;
  /** Only from browse. */
  startOffer: () => void;
  /** Only from browse. */
  startCampaignSelection: () => void;
  /** Ends any mode and returns to browse with nothing open. */
  close: () => void;
  changeShare: (id: number, share: string) => void;
  /** Takes a parcel out of the offer, as from its list. */
  removeFromOffer: (id: number) => void;
  markOfferSent: () => void;
  registerCampaignPicks: (picks: CampaignPicks | null) => void;
}

/**
 * The one owner of what choosing a parcel means. Every way of choosing (map tap, search,
 * shared URL) calls choose, and the current mode decides what happens.
 */
export function createMapMode({ parcelFacts }: Ports): MapModeStore {
  let mode: MapMode = BROWSE;
  let admin = false;
  let picks: CampaignPicks | null = null;
  // Intents for the admin's selection made before its chunk registered.
  let waiting: { op: "add" | "toggle"; id: number }[] = [];
  const listeners = new Set<() => void>();

  const set = (next: MapMode) => {
    mode = next;
    for (const listener of listeners) listener();
  };

  const toCampaign = (op: "add" | "toggle", id: number) => {
    if (picks === null) waiting.push({ op, id });
    else picks[op](id);
  };

  const addToOffer = (
    id: number,
    facts: { number: string | null; area: number },
    toggle: boolean,
  ) => {
    if (mode.kind !== "offer" || mode.sent || facts.number === null) return;
    const parcel = { id, number: facts.number, area: facts.area };
    const has = mode.selection.some((selected) => selected.id === id);
    if (!toggle && has) return;
    set({ ...mode, selection: toggleParcel(mode.selection, parcel) });
  };

  return {
    getMode: () => mode,
    subscribe: (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    setAdmin: (next) => {
      admin = next;
      if (admin || mode.kind !== "campaignSelection") return;
      waiting = [];
      set(BROWSE);
    },
    choose: ({ id, number, area }, source, { zoomTo = false } = {}) => {
      switch (mode.kind) {
        case "browse":
          if (admin) {
            set({ kind: "campaignSelection" });
            toCampaign("add", id);
          } else set({ kind: "browse", parcel: { id, zoomTo } });
          return;
        case "offer": {
          if (mode.sent) {
            set({ kind: "browse", parcel: { id, zoomTo } });
            return;
          }
          const toggle = source === "map";
          if (number !== undefined && area !== undefined) {
            addToOffer(id, { number, area }, toggle);
            return;
          }
          parcelFacts(id).then(
            (facts) => addToOffer(id, facts, toggle),
            () => undefined,
          );
          return;
        }
        case "campaignSelection":
          toCampaign(source === "map" ? "toggle" : "add", id);
          return;
      }
    },
    chooseNothing: () => {
      if (mode.kind === "browse" && mode.parcel !== null) set(BROWSE);
    },
    startOffer: () => {
      if (mode.kind === "browse") set({ kind: "offer", selection: EMPTY_SELECTION, sent: false });
    },
    startCampaignSelection: () => {
      if (mode.kind === "browse") set({ kind: "campaignSelection" });
    },
    close: () => {
      waiting = [];
      if (mode !== BROWSE) set(BROWSE);
    },
    changeShare: (id, share) => {
      if (mode.kind === "offer") set({ ...mode, selection: setShare(mode.selection, id, share) });
    },
    removeFromOffer: (id) => {
      if (mode.kind === "offer" && !mode.sent)
        set({ ...mode, selection: mode.selection.filter((parcel) => parcel.id !== id) });
    },
    markOfferSent: () => {
      if (mode.kind === "offer") set({ ...mode, sent: true });
    },
    registerCampaignPicks: (next) => {
      picks = next;
      if (next === null) return;
      const queued = waiting;
      waiting = [];
      for (const { op, id } of queued) next[op](id);
    },
  };
}

/** The map mode of one screen, created once, so the map's click routing never changes. */
export function useMapMode(admin: boolean, ports: Ports): { mode: MapMode; store: MapModeStore } {
  const [store] = useState(() => createMapMode(ports));
  useEffect(() => store.setAdmin(admin), [store, admin]);
  const mode = useSyncExternalStore(store.subscribe, store.getMode);
  return { mode, store };
}
