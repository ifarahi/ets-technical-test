import { fillRate, seatLevel } from "../seats";

const session = (overrides: Partial<Parameters<typeof seatLevel>[0]> = {}) => ({
  capacity: 20,
  availableSeats: 15,
  isFull: false,
  bookedByMe: false,
  ...overrides,
});

describe("seatLevel", () => {
  it("prioritizes the user's own booking", () => {
    expect(seatLevel(session({ bookedByMe: true, isFull: true, availableSeats: 0 }))).toBe(
      "booked",
    );
  });

  it.each([
    [{ isFull: true, availableSeats: 0 }, "full"],
    [{ availableSeats: 3 }, "low"],
    [{ availableSeats: 5 }, "low"], // 25% of 20
    [{ availableSeats: 6 }, "open"],
    [{ capacity: 4, availableSeats: 1 }, "low"],
  ] as const)("%o → %s", (overrides, expected) => {
    expect(seatLevel(session(overrides))).toBe(expected);
  });
});

describe("fillRate", () => {
  it("returns the booked share as a percentage", () => {
    expect(fillRate({ capacity: 20, availableSeats: 15 })).toBe(25);
    expect(fillRate({ capacity: 3, availableSeats: 0 })).toBe(100);
    expect(fillRate({ capacity: 0, availableSeats: 0 })).toBe(100);
  });
});
