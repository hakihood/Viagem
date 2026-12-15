import { describe, expect, it } from "vitest";
import { formatDataDate } from "./datasets";

describe("data dates", () => {
  it("writes the date the Czech way", () => {
    expect(formatDataDate("2026-12-12")).toBe("12. 12. 2026");
    expect(formatDataDate("2025-08-31")).toBe("31. 8. 2025");
  });
});
