/** Liveness probe for Docker / orchestrators. Deliberately has no dependency. */
export function GET() {
  return Response.json({ status: "ok" }, { headers: { "Cache-Control": "no-store" } });
}
