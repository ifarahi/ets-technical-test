import { cn } from "@/lib/utils";

/** Brand mark: a speech bubble with a check, i.e. "language test, booked". */
export function Logo({ className, withText = true }: { className?: string; withText?: boolean }) {
  return (
    <span className={cn("inline-flex items-center gap-2 font-semibold tracking-tight", className)}>
      <span className="grid size-8 place-items-center rounded-xl bg-linear-to-br from-brand to-brand-2 text-white shadow-md shadow-primary/25">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" className="size-4.5">
          <path
            d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4 3v-3h0A2 2 0 0 1 4 15V6.5Z"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinejoin="round"
          />
          <path
            d="m8.5 10.5 2.3 2.3 4.7-4.6"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </span>
      {withText && <span>ETS Sessions</span>}
    </span>
  );
}
