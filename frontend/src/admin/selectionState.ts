import { useSyncExternalStore } from "react";
import type { Selection } from "./campaignApi";
import { NOTHING } from "./parcelSelection";

/** What the selection tools and the selection panel share. Lives in the admin chunks only. */
export interface SelectionView {
  selection: Selection;
  drawing: boolean;
  loading: boolean;
  problem: string | null;
}

export interface SelectionActions {
  toggleLasso: () => void;
  remove: (id: number) => void;
  save: (format: "csv" | "geojson") => void;
  setProblem: (problem: string | null) => void;
}

const IDLE: SelectionView = {
  selection: NOTHING,
  drawing: false,
  loading: false,
  problem: null,
};
const NO_ACTIONS: SelectionActions = {
  toggleLasso: () => undefined,
  remove: () => undefined,
  save: () => undefined,
  setProblem: () => undefined,
};

let view = IDLE;
let actions = NO_ACTIONS;
const listeners = new Set<() => void>();

const notify = () => {
  for (const listener of listeners) listener();
};
const subscribe = (listener: () => void) => {
  listeners.add(listener);
  return () => listeners.delete(listener);
};

/** The one owner of the selection's state calls this on every change. */
export function publishSelection(next: SelectionView, nextActions: SelectionActions) {
  view = next;
  actions = nextActions;
  notify();
}

export function resetSelection() {
  publishSelection(IDLE, NO_ACTIONS);
}

export function useSelectionView(): SelectionView & {
  actions: SelectionActions;
} {
  const current = useSyncExternalStore(subscribe, () => view);
  const currentActions = useSyncExternalStore(subscribe, () => actions);
  return { ...current, actions: currentActions };
}
