import type { LassoPoint, Selection } from "./campaignApi";

export const NOTHING: Selection = {
  ids: [],
  count: 0,
  area: 0,
  basePrice: null,
  undetermined: 0,
  parcels: [],
};

interface SelectionPorts {
  /** Asks the server for the parcels with those in the lasso added, and their totals. */
  load: (parcels: number[], lasso: LassoPoint[] | null) => Promise<Selection>;
  /** Marks a parcel on the map as selected or not. */
  mark: (id: number, selected: boolean) => void;
  onChange: (selection: Selection) => void;
  onProblem: (problem: unknown) => void;
}

export interface ParcelSelection {
  toggle: (id: number) => void;
  addLasso: (lasso: LassoPoint[]) => void;
  clear: () => void;
}

/**
 * The parcels the admin selects by click and by lasso. The server answers every change with the
 * totals. Changes wait for each other, so a click during a slow lasso is never lost, but
 * a clicked parcel is marked on the map at once.
 */
export function createParcelSelection({
  load,
  mark,
  onChange,
  onProblem,
}: SelectionPorts): ParcelSelection {
  let selection = NOTHING;
  let queue: Promise<void> = Promise.resolve();
  const marked = new Set<number>();

  const setMark = (id: number, selected: boolean) => {
    if (marked.has(id) === selected) return;
    if (selected) marked.add(id);
    else marked.delete(id);
    mark(id, selected);
  };
  const show = (next: Selection) => {
    selection = next;
    const ids = new Set(next.ids);
    for (const id of marked) if (!ids.has(id)) setMark(id, false);
    for (const id of ids) setMark(id, true);
    onChange(next);
  };
  const enqueue = (change: () => Promise<Selection>) => {
    queue = queue.then(change).then(show, (problem: unknown) => {
      show(selection);
      onProblem(problem);
    });
  };

  return {
    toggle: (id) => {
      setMark(id, !marked.has(id));
      enqueue(async () => {
        const without = selection.ids.filter((selected) => selected !== id);
        const ids = without.length < selection.ids.length ? without : [...selection.ids, id];
        return ids.length === 0 ? NOTHING : load(ids, null);
      });
    },
    addLasso: (lasso) => enqueue(async () => load(selection.ids, lasso)),
    clear: () => enqueue(async () => Promise.resolve(NOTHING)),
  };
}
