import { describe, expect, it } from "vitest";
import type { LassoPoint, Selection } from "./campaignApi";
import { createParcelSelection, NOTHING } from "./parcelSelection";

/** RÚIAN ids of 1726/1, 1722/15 and 1722/17 in KÚ Jičín. */
const FIELD = 1_762_045_604;
const IN_LASSO = [2_526_534_604, 2_526_536_604];

const LASSO: LassoPoint[] = [
  [15.3885, 50.444],
  [15.3895, 50.444],
  [15.3895, 50.4473],
];

/** A server that answers only when the test lets it. */
function setUp() {
  const answers: (() => void)[] = [];
  const marked = new Set<number>();
  const shown: Selection[] = [];
  const problems: unknown[] = [];
  let refuse = false;
  const selection = createParcelSelection({
    load: async (parcels, lasso) => {
      await new Promise<void>((resolve) => {
        answers.push(resolve);
      });
      if (refuse) throw new Error("refused");
      const ids = [...new Set([...parcels, ...(lasso === null ? [] : IN_LASSO)])];
      return { ...NOTHING, ids, count: ids.length };
    },
    mark: (id, selected) => {
      if (selected) marked.add(id);
      else marked.delete(id);
    },
    onChange: (next) => shown.push(next),
    onProblem: (problem) => problems.push(problem),
  });
  const answer = async () => {
    await new Promise((resolve) => {
      setTimeout(resolve);
    });
    answers.shift()?.();
    await new Promise((resolve) => {
      setTimeout(resolve);
    });
  };
  return { selection, marked, shown, problems, answer, refuse: () => (refuse = true) };
}

describe("parcel selection of the admin", () => {
  it("marks a clicked parcel before the server answers", async () => {
    const { selection, marked, shown, answer } = setUp();

    selection.toggle(FIELD);
    expect([...marked]).toEqual([FIELD]);
    expect(shown).toEqual([]);

    await answer();
    expect(shown.at(-1)?.ids).toEqual([FIELD]);

    selection.toggle(FIELD);
    expect([...marked]).toEqual([]);
    await answer();
    expect(shown.at(-1)).toEqual(NOTHING);
  });

  it("keeps a click made while the lasso is on its way", async () => {
    const { selection, marked, shown, answer } = setUp();

    selection.addLasso(LASSO);
    selection.toggle(FIELD);
    await answer();
    await answer();

    expect(shown.at(-1)?.ids).toEqual([...IN_LASSO, FIELD]);
    expect(marked).toEqual(new Set([...IN_LASSO, FIELD]));
  });

  it("goes back to the last known selection when the server refuses", async () => {
    const { selection, marked, shown, problems, answer, refuse } = setUp();
    selection.toggle(FIELD);
    await answer();

    refuse();
    selection.toggle(IN_LASSO[0] ?? 0);
    await answer();

    expect([...marked]).toEqual([FIELD]);
    expect(shown.at(-1)?.ids).toEqual([FIELD]);
    expect(problems).toHaveLength(1);
  });
});
