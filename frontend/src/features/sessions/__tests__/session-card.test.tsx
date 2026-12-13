import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { toast } from "sonner";

import type { TestSession } from "@/lib/api/types";

import { renderWithIntl } from "../../../../test/render";
import { bookSession } from "../actions";
import { SessionCard } from "../components/session-card";

jest.mock("../actions", () => ({ bookSession: jest.fn() }));
jest.mock(
  "@/i18n/navigation",
  () => jest.requireActual("../../../../test/navigation-mock").navigationMock,
);
jest.mock("sonner", () => ({ toast: { success: jest.fn(), error: jest.fn() } }));

const book = jest.mocked(bookSession);

const session = (overrides: Partial<TestSession> = {}): TestSession => ({
  id: "6750c1f2a8b4e2a1c3d4e5f6",
  language: "de",
  startsAt: "2027-03-15T08:00:00Z",
  location: "ETS Test Center - Berlin Mitte",
  capacity: 20,
  availableSeats: 12,
  isFull: false,
  bookedByMe: false,
  ...overrides,
});

describe("SessionCard", () => {
  beforeEach(() => jest.clearAllMocks());

  it("shows the session details in Paris time", () => {
    renderWithIntl(<SessionCard session={session()} />);

    expect(screen.getByRole("heading", { name: "Allemand" })).toBeInTheDocument();
    expect(screen.getByText(/lundi · 09:00/i)).toBeInTheDocument();
    expect(screen.getByText("ETS Test Center - Berlin Mitte")).toBeInTheDocument();
    expect(screen.getByText("12 places restantes")).toBeInTheDocument();
    expect(screen.getByRole("meter")).toHaveAttribute("aria-valuenow", "40");
  });

  it("disables booking when the session is full", () => {
    renderWithIntl(<SessionCard session={session({ isFull: true, availableSeats: 0 })} />);
    expect(screen.getByRole("button", { name: "Complet" })).toBeDisabled();
  });

  it("marks sessions the user already booked", () => {
    renderWithIntl(<SessionCard session={session({ bookedByMe: true })} />);
    expect(screen.getByRole("button", { name: "Réservée" })).toBeDisabled();
  });

  it("books after confirmation", async () => {
    book.mockResolvedValue({ ok: true, data: undefined });
    renderWithIntl(<SessionCard session={session()} />);

    await userEvent.click(screen.getByRole("button", { name: "Réserver" }));
    expect(await screen.findByRole("alertdialog")).toHaveTextContent("session Allemand");
    await userEvent.click(screen.getByRole("button", { name: "Confirmer" }));

    await waitFor(() =>
      expect(toast.success).toHaveBeenCalledWith("Réservation confirmée. À bientôt !"),
    );
    expect(book).toHaveBeenCalledWith("6750c1f2a8b4e2a1c3d4e5f6");
  });

  it("explains why a booking failed", async () => {
    book.mockResolvedValue({ ok: false, code: "session_full" });
    renderWithIntl(<SessionCard session={session()} />);

    await userEvent.click(screen.getByRole("button", { name: "Réserver" }));
    await userEvent.click(await screen.findByRole("button", { name: "Confirmer" }));

    await waitFor(() => expect(toast.error).toHaveBeenCalledWith("Cette session est complète."));
  });
});
