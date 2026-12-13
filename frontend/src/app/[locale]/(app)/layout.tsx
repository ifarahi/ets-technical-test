import { MobileNav } from "@/components/layout/main-nav";
import { SiteHeader } from "@/components/layout/site-header";

/**
 * Authenticated area. The shell (header, navigation) is static and prerendered;
 * only the user menu and page content stream in per request.
 */
export default function AppLayout({ children }: LayoutProps<"/[locale]">) {
  return (
    <div className="relative flex min-h-dvh flex-col">
      <div
        className="bg-aurora pointer-events-none absolute inset-x-0 top-0 -z-10 h-96"
        aria-hidden
      />
      <SiteHeader />
      <main
        id="main"
        className="mx-auto w-full max-w-6xl flex-1 px-4 pt-6 pb-28 sm:px-6 sm:pt-10 md:pb-16"
      >
        {children}
      </main>
      <MobileNav />
    </div>
  );
}
