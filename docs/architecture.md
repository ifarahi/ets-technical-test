# Architecture and design decisions

This document explains *why* the project is built the way it is. The [README](../README.md) covers *how* to run it.

## Overview

```mermaid
flowchart LR
    Browser -->|"HTML, RSC, Server Actions<br/>httpOnly session cookie"| Web
    subgraph Web["frontend (Next.js)"]
        direction TB
        P[proxy.ts] --> RSC[Server Components]
        P --> SA[Server Actions]
        RSC --> AC[API client]
        SA --> AC
    end
    AC -->|"internal network<br/>Bearer JWT"| API
    Client["API client / Swagger UI"] -->|HTTPS + JWT| API
    subgraph API["backend (FrankenPHP)"]
        direction TB
        C[Controllers] --> D[DTOs + Validator]
        D --> S[Services]
        S --> R[Repositories]
    end
    R -->|ODM + driver sessions| DB[("MongoDB replica set")]
```

The API is layered so that each layer has a single reason to change:

| Layer | Responsibility | Never does |
|---|---|---|
| Controller | HTTP mapping, access attributes, OpenAPI docs | business rules |
| DTO | input shape and validation (`#[MapRequestPayload]`, `#[MapQueryString]`), output shape | persistence |
| Service | business rules, transactions | HTTP |
| Repository | queries, atomic updates | business decisions |
| Document | data and invariants (e.g. emails normalized, UTC dates) | I/O |

## Frontend

### The browser never calls the API (BFF)

The Next.js server is a *backend for the frontend*. Server Components read data and Server Actions run mutations against Symfony over the internal Docker network (`API_URL=http://backend:8080`). The browser only talks to Next.js.

- **The JWT is never readable by JavaScript.** At login, the Server Action stores it in an `httpOnly`, `SameSite=Lax` cookie (`Secure` behind HTTPS). An XSS bug could not exfiltrate it, unlike a token kept in `localStorage`.
- **CSRF**: Server Actions only accept `POST` requests whose `Origin` matches the host (built into Next.js), and the cookie is `SameSite=Lax`.
- **No CORS, no extra round trip**: data is fetched next to the API and arrives already rendered.
- **Client IPs are forwarded.** All API calls come from the Next.js server, so it forwards the visitor's IP in `X-Forwarded-For`, and Symfony trusts that header from private networks only (`SYMFONY_TRUSTED_PROXIES=PRIVATE_SUBNETS`). Rate limits then apply per visitor instead of throttling every user together. *Trade-off*: Next.js keeps a client-supplied `X-Forwarded-For`, so in production it must sit behind a reverse proxy that overwrites the header, which is the standard self-hosting setup.
- The API stays a public, documented REST API: Swagger UI, mobile apps or partners can use it directly.

### Authentication flow

| Step | Where | What |
|---|---|---|
| Optimistic check | `proxy.ts` | Reads the cookie and the token's `exp` claim (no network call). Signed-out visitors go to `/login?from=…`, signed-in ones skip `/login`. Expired cookies are deleted. |
| Real check | `requireUser()` / API | Every page and Server Action calls the API with the token; Symfony verifies the signature and reloads the user. A `401` sends the user back to the login page with a "session expired" message. |
| Return path | login action | `from` is validated against open redirects (`//evil.com`, `https://…`, backslashes) before redirecting. |

Server Actions are public HTTP endpoints: each one re-validates its arguments with the same zod schemas as the forms, reads the token from the cookie itself, and lets the API decide ownership (`ReservationVoter`). They return only an error `code` and the names of rejected fields, never raw API messages.

### Rendering: static shell, streamed data

`cacheComponents` (Partial Prerendering) is enabled. For every route the build produces a **static shell**: layout, header, navigation, titles, skeletons. Anything that reads the session cookie or the search params sits behind a `<Suspense>` boundary and **streams in** at request time. A visitor sees the page frame instantly on every navigation, and only the personal data waits for the API.

- User data is fetched with `cache: "no-store"`: never shared between users.
- `requireUser()` is wrapped in React `cache()`: the header and the page share one `/me` call per request.
- After a mutation, `revalidatePath` refreshes the current page and drops stale prefetched pages, so seat counts and "booked" badges are always right.
- Filters and pagination live in the URL (`/sessions?language=de&page=2`): shareable, back-button friendly, and the pages work without JavaScript. Pagination links are real links, prefetched by Next.js, with a pending indicator (`useLinkStatus`).

### Code organization

Code is grouped **by feature** (`features/auth`, `sessions`, `reservations`, `account`). Each feature has `queries.ts` (server-only reads), `actions.ts` (Server Actions), `schemas.ts` (zod) and `components/`. Pure logic (filter parsing, seat levels, date splitting) sits in small modules without framework imports, so it is unit-tested directly. `server-only` guards make it a build error to import the API client or the cookie helpers into client code.

### Forms and errors

Forms use react-hook-form with the zod schemas shared with the Server Actions. Validation messages are translation keys, so one schema serves both languages and both sides. Server failures come back as the API's stable `code` and are mapped in one place:

- a field-level problem (`email_already_used`, a `violations` entry) is shown under the matching input, which gets focus;
- anything else becomes an inline alert or a toast;
- `unauthorized` redirects to the login page.

### Internationalization

next-intl, with French as the default (no URL prefix) and English under `/en`. The locale is a root route parameter read with `next/root-params`, so both languages are prerendered. Messages are typed from `fr.json`: a missing key or ICU argument fails the build, and a unit test checks that both catalogs have the same keys. Language names come from `Intl.DisplayNames`, and dates use the `Europe/Paris` time zone, because that is where the sessions take place and server and browser time zones must not change what a candidate reads.

### Design system

- **Brand tokens**: the colors and typeface of the ETS Global website (etsglobal.org): deep green `#0a4d2b`, cream `#f5f3ec`, sage `#a9c0b5`, lime `#b5be0f` for calls to action, Open Sans. Errors, warnings and success also reuse the site's own colors. The dark theme is derived from the same greens, with the lime as its primary color for contrast. Following the brand, the UI is flat: solid colors, small radii, no gradients.
- **Components**: shadcn/ui on Base UI primitives (accessible dialogs, menus, select), styled with Tailwind CSS 4.
- **Mobile first**: a bottom tab bar within thumb reach on phones, a top navigation on desktop, large touch targets, safe-area insets.
- **Accessibility**: skip link, landmarks, `aria-current` navigation, labelled inputs with `aria-describedby` errors, `role="alert"` messages, a `meter` role for seat usage, confirmation dialogs with focus management, and `prefers-reduced-motion` respected.

## Data model

Three collections, as required:

| Collection | Fields | Indexes |
|---|---|---|
| `users` | `_id`, `name`, `email`, `password` (hash), `roles`, `createdAt`, `updatedAt` | unique `email` |
| `sessions` | `_id`, `language`, `startsAt`, `location`, `capacity`, `availableSeats`, `createdAt`, `updatedAt` | `startsAt`; `language + startsAt` |
| `reservations` | `_id`, `sessionId`, `userId`, `reservedAt` | **unique** `sessionId + userId`; `userId + reservedAt` |

- **Date and time are one field.** The brief lists *date* and *heure* separately; they are stored as a single UTC instant (`startsAt`). Two fields would make sorting, filtering ("upcoming"), and time zones error-prone. Clients format the date and the time in the user's time zone.
- **`availableSeats` is a stored counter**, not computed from reservations: a computed value cannot be checked and decremented atomically. Its consistency with the reservations is guaranteed by transactions (below) and verified by tests.
- **Languages** are ISO 639-1 codes (`en`, `fr`…), validated against an enum. Clients render localized names.
- The class is named `TestSession` to avoid any confusion with HTTP or database sessions; the collection is `sessions`.
- Indexes are declared on the documents and applied at startup (`doctrine:mongodb:schema:update`), so the schema lives in the code.

## Booking consistency

"Book a seat" must hold three rules at once, even when many users click at the same moment: never sell more seats than the capacity, never book the same session twice, never book a session that has started.

```mermaid
sequenceDiagram
    participant API as ReservationService
    participant S as sessions
    participant R as reservations
    API->>API: friendly pre-checks (started? already booked?)
    rect rgb(235, 245, 255)
    note over API,R: one MongoDB transaction
    API->>S: updateOne {_id, startsAt > now, availableSeats > 0} $inc -1
    alt no document matched
        API-->>API: abort: session full or started (409)
    end
    API->>R: insertOne {sessionId, userId}
    alt duplicate key (unique index)
        API-->>API: abort: already booked (409), seat given back by the abort
    end
    end
```

1. **The seat is taken by a single conditional update**: the filter (`availableSeats > 0`, `startsAt > now`) and the decrement are atomic on the server. Two concurrent requests for the last seat cannot both match. There is no "read the count, then write it back".
2. **The unique index on `(sessionId, userId)`** is the source of truth for "book once". The pre-check only gives a nicer error; the index holds under races.
3. **Both writes share a transaction**, so the counter and the reservations can never disagree: if inserting the reservation fails, the seat decrement is rolled back. Write conflicts between concurrent transactions are retried automatically by the driver (`TransactionRunner`).

The same approach is used elsewhere:

- **Cancelling** deletes the reservation and gives the seat back in one transaction. A second concurrent cancellation finds nothing to delete and cannot release the seat twice.
- **Changing the capacity** is one pipeline update that recomputes `availableSeats` server-side from the current document and is guarded by `capacity >= booked seats`. A booking happening at the same moment is never lost.
- **Deleting a session** checks for reservations inside a transaction. A concurrent booking either commits first and blocks the deletion, or conflicts and fails.

MongoDB runs as a **single-node replica set** because transactions require one. In production, it would be a 3-member replica set or a managed cluster; the code does not change.

## Authentication and authorization

- **Stateless JWT** (RS256). The key pair is generated on first start into a volume, protected by a passphrase from the environment. Tokens live 1 hour by default (`JWT_TOKEN_TTL`).
- **The token subject (`sub`) is the user id, not the email.** A user can change their email without being logged out, and an email cannot be re-used to impersonate a former account. The `UserProvider` loads users by email at login and by id afterwards.
- **The user is reloaded on every request**: a deleted account or a revoked role takes effect immediately, not when the token expires.
- **Authorization is declared where it applies**: `access_control` requires authentication for all of `/api` except the public endpoints; `#[IsGranted('ROLE_ADMIN')]` protects session management; a **voter** (`ReservationVoter`) restricts reservations to their owner, administrators included.

## Security measures

| Threat | Measure |
|---|---|
| Credential stuffing / brute force | Login throttled (5 failures per minute per user and IP); registration rate limited per IP |
| Password leaks | Hashed with the `auto` algorithm (bcrypt / argon2), password strength required at sign-up |
| Database compromise blast radius | The API connects with a user that only has `readWrite` on its own database; MongoDB authentication is on; its port is bound to localhost only |
| Information leaks | Unexpected errors return a generic message (details only in debug); unknown resources and access errors use generic messages; no `Server` header |
| Injection | All input is deserialized into typed DTOs and validated; ids are checked against the ObjectId format before reaching a query |
| Browser attacks on the API / docs | `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`; CORS restricted to configured origins; Swagger UI served without third-party CDN |
| Container escape impact | Both production images run as non-root users |
| Token theft from the browser | The JWT stays in an `httpOnly` cookie set by the Next.js server; the browser never sees it |
| CSRF on mutations | Server Actions check the `Origin` header; the cookie is `SameSite=Lax` |
| Open redirects | The post-login `from` path is validated |
| Shared rate limits behind the BFF | The visitor IP is forwarded and trusted from private networks only |

## Errors

Every error under `/api` is an [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457) problem document with a stable, machine-readable `code`. Business rule violations are exceptions in `App\Exception` that declare their HTTP status with Symfony's `#[WithHttpStatus]` attribute: the domain stays free of HTTP code, and a single subscriber (`ApiExceptionSubscriber`) renders the response. Authentication errors from the JWT bundle use the same format.

## Runtime and performance

- **Next.js standalone output** (production): a minimal Node.js server with only the files it needs (~220 MB image), static assets fingerprinted and cached forever.
- **FrankenPHP in worker mode** (production): the Symfony kernel boots once per worker and stays in memory, instead of once per request. The compiled container, OPcache without timestamp checks, and a classmap-authoritative autoloader complete the setup.
- **Queries are bounded**: listing sessions is 3 indexed queries whatever the page size (page, count, which of them I booked); listing my reservations loads their sessions in one extra query (`prime`), with no N+1.
- **PHP 8.5 rather than 8.6**: PHP 8.6.0 was released three weeks before this project. Xdebug, PCOV (coverage) and APCu did not build on it yet. 8.5 is the latest version the whole toolchain supports. Upgrading is a one-line change (`PHP_VERSION` in the Dockerfile).

## Quality

- **PHPStan at level max** on the source and the tests, with the Symfony container and the PHPUnit extension: no baseline, no ignored errors.
- **PHP-CS-Fixer** with the Symfony, risky and PHP 8.5 migration rule sets.
- **Tests** cover every endpoint through the real kernel and database, plus unit tests for the domain, security and error mapping. Time-dependent rules use a mocked clock, injected as `ClockInterface` in the services.
- **Frontend**: TypeScript strict (with `noUncheckedIndexedAccess`), ESLint (Next.js rules), Prettier with Tailwind class sorting, Jest + Testing Library for logic and client components, Playwright on desktop and mobile against the production stack.
- **CI** runs all of the above in the same containers as development, plus dependency audits, the production image builds, and the end-to-end suite against `docker compose up`.

## What I would add next

- **Refresh tokens**: short-lived access tokens rotated by the Next.js server, so sessions last longer than one hour without lengthening the JWT lifetime.
- **Optimistic UI** for booking (`useOptimistic`), and live seat counts (server-sent events) on the sessions page.
- **Waiting lists** for full sessions, and notifications by email when a seat frees up.
- **Observability**: structured request logs with correlation ids, metrics (FrankenPHP exposes Prometheus metrics), tracing.
- **Load test** of the booking endpoint (k6) to demonstrate the absence of overselling at scale.
- **Re-authentication** (current password) before changing an email.
