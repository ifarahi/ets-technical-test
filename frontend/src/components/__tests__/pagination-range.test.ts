import { paginationRange } from "../pagination-range";

describe("paginationRange", () => {
  it("lists every page when there are few", () => {
    expect(paginationRange(2, 5)).toEqual([1, 2, 3, 4, 5]);
  });

  it("collapses both sides around the current page", () => {
    expect(paginationRange(6, 12)).toEqual([1, "ellipsis-start", 5, 6, 7, "ellipsis-end", 12]);
  });

  it("only collapses the far side at the edges", () => {
    expect(paginationRange(1, 12)).toEqual([1, 2, "ellipsis-end", 12]);
    expect(paginationRange(12, 12)).toEqual([1, "ellipsis-start", 11, 12]);
  });

  it("returns nothing without pages", () => {
    expect(paginationRange(1, 0)).toEqual([]);
  });
});
