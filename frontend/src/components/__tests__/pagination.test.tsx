import { screen, within } from "@testing-library/react";

import { renderWithIntl } from "../../../test/render";
import { Pagination } from "../pagination";

jest.mock(
  "@/i18n/navigation",
  () => jest.requireActual("../../../test/navigation-mock").navigationMock,
);
jest.mock("next/link", () => ({ useLinkStatus: () => ({ pending: false }) }));

describe("Pagination", () => {
  it("renders nothing for a single page", () => {
    const { container } = renderWithIntl(
      <Pagination pathname="/sessions" page={1} totalPages={1} />,
    );
    expect(container).toBeEmptyDOMElement();
  });

  it("links to neighbours and keeps the active filter", () => {
    renderWithIntl(
      <Pagination pathname="/sessions" page={2} totalPages={6} query={{ language: "de" }} />,
    );
    const nav = screen.getByRole("navigation", { name: "Pagination" });

    expect(within(nav).getByRole("link", { name: /précédent/i })).toHaveAttribute(
      "href",
      "/sessions?language=de",
    );
    expect(within(nav).getByRole("link", { name: /suivant/i })).toHaveAttribute(
      "href",
      "/sessions?language=de&page=3",
    );
    expect(within(nav).getByRole("link", { name: "Aller à la page 2" })).toHaveAttribute(
      "aria-current",
      "page",
    );
    expect(within(nav).getByText("Page 2 sur 6")).toBeInTheDocument();
  });

  it("disables 'next' on the last page", () => {
    renderWithIntl(<Pagination pathname="/sessions" page={6} totalPages={6} />);
    expect(screen.queryByRole("link", { name: /suivant/i })).not.toBeInTheDocument();
  });
});
