# Architecture and design decisions

This document explains *why* the project is built the way it is. The [README](../README.md) covers *how* to run it.

## Overview

```mermaid
flowchart LR
    Client["Browser / API client"] -->|HTTPS + JWT| API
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
| Container escape impact | The production image runs as a non-root user |

## Errors

Every error under `/api` is an [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457) problem document with a stable, machine-readable `code`. Business rule violations are exceptions in `App\Exception` that declare their HTTP status with Symfony's `#[WithHttpStatus]` attribute: the domain stays free of HTTP code, and a single subscriber (`ApiExceptionSubscriber`) renders the response. Authentication errors from the JWT bundle use the same format.

## Runtime and performance

- **FrankenPHP in worker mode** (production): the Symfony kernel boots once per worker and stays in memory, instead of once per request. The compiled container, OPcache without timestamp checks, and a classmap-authoritative autoloader complete the setup.
- **Queries are bounded**: listing sessions is 3 indexed queries whatever the page size (page, count, which of them I booked); listing my reservations loads their sessions in one extra query (`prime`), with no N+1.
- **PHP 8.5 rather than 8.6**: PHP 8.6.0 was released three weeks before this project. Xdebug, PCOV (coverage) and APCu did not build on it yet. 8.5 is the latest version the whole toolchain supports. Upgrading is a one-line change (`PHP_VERSION` in the Dockerfile).

## Quality

- **PHPStan at level max** on the source and the tests, with the Symfony container and the PHPUnit extension: no baseline, no ignored errors.
- **PHP-CS-Fixer** with the Symfony, risky and PHP 8.5 migration rule sets.
- **Tests** cover every endpoint through the real kernel and database, plus unit tests for the domain, security and error mapping. Time-dependent rules use a mocked clock, injected as `ClockInterface` in the services.
- **CI** runs all of the above in the same containers as development, plus a dependency audit and a production image build.

## What I would add next

- **Refresh tokens** (short-lived access tokens with rotation), or HTTP-only cookies issued by the frontend server.
- **Waiting lists** for full sessions, and notifications by email when a seat frees up.
- **Observability**: structured request logs with correlation ids, metrics (FrankenPHP exposes Prometheus metrics), tracing.
- **Load test** of the booking endpoint (k6) to demonstrate the absence of overselling at scale.
- **Re-authentication** (current password) before changing an email.
