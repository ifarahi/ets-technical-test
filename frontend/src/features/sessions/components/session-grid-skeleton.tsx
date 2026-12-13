import { Skeleton } from "@/components/ui/skeleton";

export function SessionGridSkeleton({ count = 6 }: { count?: number }) {
  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-busy>
      {Array.from({ length: count }, (_, i) => (
        <div key={i} className="space-y-5 rounded-xl border bg-card p-5">
          <div className="flex gap-3">
            <Skeleton className="h-14 w-14 rounded-xl" />
            <div className="flex-1 space-y-2 pt-1">
              <Skeleton className="h-4 w-24" />
              <Skeleton className="h-3.5 w-40" />
            </div>
          </div>
          <Skeleton className="h-3.5 w-3/4" />
          <Skeleton className="h-1.5 w-full" />
          <Skeleton className="h-10 w-full rounded-xl" />
        </div>
      ))}
    </div>
  );
}
