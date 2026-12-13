import type { ComponentProps } from "react";

import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { cn } from "@/lib/utils";

export function SubmitButton({
  pending,
  children,
  className,
  ...props
}: ComponentProps<typeof Button> & { pending: boolean }) {
  return (
    <Button
      type="submit"
      size="lg"
      disabled={pending}
      aria-busy={pending || undefined}
      className={cn("h-11 rounded-xl text-sm md:h-10", className)}
      {...props}
    >
      {pending && <Spinner data-icon="inline-start" aria-hidden />}
      {children}
    </Button>
  );
}
