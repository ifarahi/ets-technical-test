export type PageItem = number | "ellipsis-start" | "ellipsis-end";

/**
 * Compact page list: always the first and last pages, the current page and its
 * neighbours, with ellipses in between. e.g. (6, 12) → 1 … 5 6 7 … 12
 */
export function paginationRange(current: number, total: number, siblings = 1): PageItem[] {
  if (total <= 0) return [];

  // first + last + current + 2*siblings + 2 ellipses
  const maxVisible = 2 * siblings + 5;
  if (total <= maxVisible) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }

  const start = Math.max(2, current - siblings);
  const end = Math.min(total - 1, current + siblings);
  const items: PageItem[] = [1];

  if (start > 2) items.push("ellipsis-start");
  for (let page = start; page <= end; page++) items.push(page);
  if (end < total - 1) items.push("ellipsis-end");

  items.push(total);
  return items;
}
