import { CalendarDays, Ticket, UserRound, type LucideIcon } from "lucide-react";

export type NavItem = {
  href: "/reservations" | "/sessions" | "/account";
  key: "reservations" | "sessions" | "account";
  icon: LucideIcon;
};

export const NAV_ITEMS: NavItem[] = [
  { href: "/reservations", key: "reservations", icon: Ticket },
  { href: "/sessions", key: "sessions", icon: CalendarDays },
  { href: "/account", key: "account", icon: UserRound },
];
