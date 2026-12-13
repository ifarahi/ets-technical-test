# Frontend: Next.js

The web app of the ETS booking project. See the [project README](../README.md) to run it, and [docs/architecture.md](../docs/architecture.md#frontend) for the design decisions.

Everything runs in Docker from the repository root:

```bash
make dev              # http://localhost:3000 with hot reload
make front-qa         # ESLint, Prettier, TypeScript, Jest
make e2e              # Playwright, against the running stack
make npm c="install some-package"
```

| Path                   | Content                                                                                               |
| ---------------------- | ----------------------------------------------------------------------------------------------------- |
| `src/app/[locale]`     | Routes: `(auth)` login and register, `(app)` reservations, sessions and account                       |
| `src/features/*`       | One folder per domain: `queries.ts`, `actions.ts` (Server Actions), `schemas.ts` (zod), `components/` |
| `src/lib`              | API client and error codes, session cookie, shared validation, formatting                             |
| `src/i18n`, `messages` | next-intl configuration and the French / English catalogs                                             |
| `src/proxy.ts`         | Locale routing and optimistic auth redirects                                                          |
| `src/components/ui`    | shadcn/ui components (Base UI), kept as generated                                                     |
| `e2e`                  | Playwright tests                                                                                      |

Environment (set by Docker Compose):

| Variable                        | Default                 | Purpose                                                             |
| ------------------------------- | ----------------------- | ------------------------------------------------------------------- |
| `API_URL`                       | `http://localhost:8000` | Symfony API base URL, server side only                              |
| `COOKIE_SECURE`                 | `true` in production    | Mark the session cookie `Secure` (set `false` for plain-HTTP demos) |
| `SESSION_MAX_AGE`               | `3600`                  | Session cookie lifetime in seconds; keep it ≤ the JWT lifetime      |
| `NEXT_PUBLIC_SHOW_DEMO_ACCOUNT` | shown                   | Set to `0` to hide the demo credentials on the login page           |
