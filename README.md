# ETS — Language Test Session Booking

A web application to book seats in language test sessions: candidates sign up, browse upcoming sessions, book and cancel seats, and manage their account. French by default, English available, mobile first, light and dark themes.

![Available sessions: language filter, seats left, booking](docs/screenshots/sessions.png)

| Layer | Stack |
|---|---|
| Frontend | **Next.js 16** (App Router, Cache Components, Server Actions) · **React 19** · **TypeScript** (strict) |
| UI | **Tailwind CSS 4** · shadcn/ui on Base UI · ETS Global brand colors and Open Sans · next-intl (fr / en) |
| API | **Symfony 8.2** on **PHP 8.5**, served by **FrankenPHP** in worker mode |
| Database | **MongoDB 9.0** (replica set, multi-document transactions), Doctrine MongoDB ODM |
| Auth | JWT (LexikJWTAuthenticationBundle, RS256), kept in an httpOnly cookie by the Next.js server |
| Docs | OpenAPI 3 / Swagger UI (NelmioApiDocBundle) |
| Quality | PHPUnit 13 · PHPStan (max) · PHP-CS-Fixer · Jest + Testing Library · Playwright · ESLint · Prettier · GitHub Actions |

---

## Quick start

Only **Docker** (with Compose v2) is required. Nothing runs on the host.

```bash
git clone <repository-url> ets && cd ets
docker compose up -d --build --wait
```

| What | Where |
|---|---|
| **Web app** | **http://localhost:3000** |
| API | http://localhost:8000/api |
| Swagger UI | http://localhost:8000/api/docs |
| OpenAPI document | http://localhost:8000/api/docs.json |
| Health check | http://localhost:8000/api/health |

Demo data is loaded on the first start (49 upcoming sessions, a few reservations):

| Role | Email | Password |
|---|---|---|
| Candidate | `candidate@ets.test` | `Candidate#2026` |
| Administrator | `admin@ets.test` | `Admin#2026` |

**Try the app:** open http://localhost:3000, sign in with the candidate account (it is shown on the login page) and you land on your reservations. From there: browse and filter the sessions, book a seat, cancel it, edit your profile, switch to English or to the dark theme. It works the same on a phone.

**Try the API in Swagger UI:** open `/api/docs`, run `POST /api/auth/login` with an account above, click **Authorize** and paste the `token`.

Or with curl:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/auth/login -H 'Content-Type: application/json' \
  -d '{"email":"candidate@ets.test","password":"Candidate#2026"}' | jq -r .token)

curl -s "localhost:8000/api/sessions?page=1&limit=5&language=fr" -H "Authorization: Bearer $TOKEN" | jq
```

Stop with `docker compose down` (add `--volumes` to delete the data).

---

## Configuration

Every setting has a working local default, so no configuration is needed to run the project. To change one, copy [`.env.example`](.env.example) to `.env`; each variable is documented there (ports, MongoDB credentials, JWT passphrase and lifetime, CORS origins, demo data, secure cookies).

Secrets never live in the repository: `.env` is git-ignored, the JWT key pair is generated on first start into a Docker volume, and the committed `backend/.env` only holds non-secret defaults.

---

## Web app

| Page | What it does |
|---|---|
| `/login` | Sign in. Redirects to **My reservations**, or back to the page that was requested before signing in |
| `/register` | Create an account (strength rules enforced by the API, explained in the form) |
| `/reservations` | Landing page: next session with a countdown, upcoming and past bookings, cancellation with confirmation |
| `/sessions` | Upcoming sessions (language, date, time, location, seats left), filter by language, pagination, booking with confirmation |
| `/account` | Name and email, editable |

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/login.png" alt="Sign-in page"></td>
    <td width="50%"><img src="docs/screenshots/bookings.png" alt="My bookings: next session and upcoming bookings"></td>
  </tr>
  <tr>
    <td align="center"><sub>Sign in</sub></td>
    <td align="center"><sub>My bookings, the landing page after signing in</sub></td>
  </tr>
</table>

French URLs have no prefix (`/sessions`), English ones do (`/en/sessions`). Dates and times are always shown in Paris time, where the sessions take place.

How it works, in short (details in [docs/architecture.md](docs/architecture.md#frontend)):

- **The browser never talks to the API.** Next.js Server Components fetch data and Server Actions run mutations against Symfony over the internal Docker network. The JWT lives in an **httpOnly, SameSite cookie**, out of reach of JavaScript, and there is no CORS round trip.
- **Fast by default.** With Cache Components, every page ships a prerendered static shell (header, navigation, titles) instantly; only the user's data streams in, behind skeletons.
- **Every Server Action re-validates its input** (the same zod schemas as the forms) and re-reads the session: they are public endpoints and trust nothing from the client.
- **Errors are typed end to end**: the API's stable `code` (`session_full`, `email_already_used`…) is translated in the UI, and field errors land on the right input.

---

## API overview

All endpoints are under `/api` and exchange JSON. Everything except registration, login, health and docs requires `Authorization: Bearer <token>`.

| Method | Endpoint | Description | Access |
|---|---|---|---|
| `POST` | `/auth/register` | Create an account (returns a token) | Public, rate limited |
| `POST` | `/auth/login` | Exchange credentials for a token | Public, throttled |
| `GET` | `/me` | My account | User |
| `PATCH` | `/me` | Update my name and/or email | User |
| `GET` | `/sessions?page&limit&language` | Upcoming sessions, paginated | User |
| `GET` | `/sessions/{id}` | One session | User |
| `POST` | `/sessions` | Create a session | **Admin** |
| `PUT` | `/sessions/{id}` | Replace a session | **Admin** |
| `DELETE` | `/sessions/{id}` | Delete a session without reservations | **Admin** |
| `GET` | `/me/reservations` | My reservations | User |
| `POST` | `/reservations` | Book a seat `{"sessionId": "…"}` | User |
| `GET` | `/reservations/{id}` | One of my reservations | Owner |
| `DELETE` | `/reservations/{id}` | Cancel one of my reservations | Owner |
| `GET` | `/health` | Liveness + database check | Public |

**Business rules**

- A seat can only be booked if the session has not started and has a seat left.
- A user can book a given session only once.
- Only the owner of a reservation can see or cancel it, and only before the session starts.
- A session's capacity can never drop below the seats already booked; a session with reservations cannot be deleted.

These rules hold **under concurrent requests**: see [how booking stays consistent](docs/architecture.md#booking-consistency).

**Errors** follow [RFC 9457 — Problem Details](https://www.rfc-editor.org/rfc/rfc9457) (`application/problem+json`), with a stable `code` clients can rely on:

```json
{
  "type": "about:blank",
  "title": "Conflict",
  "status": 409,
  "detail": "This session is full.",
  "code": "session_full"
}
```

Validation errors (`422`, `validation_failed`) add a `violations` list of `{ "field", "message" }`. All codes are listed per endpoint in Swagger UI.

---

## Development

`make` lists every shortcut. All of them run inside the containers.

```bash
make dev        # development stack: sources mounted, hot reload (Next.js), Xdebug available
make qa         # what CI runs, backend + frontend
make e2e        # Playwright end-to-end tests against the running stack

# Frontend
make front-qa         # ESLint + Prettier + TypeScript + Jest
make front-test       # Jest
make front-coverage   # Jest with coverage (frontend/coverage)
make npm c="install some-package"

# Backend
make back-qa    # coding style + static analysis + tests
make test       # PHPUnit
make coverage   # PHPUnit with an HTML coverage report (backend/var/coverage)
make stan       # PHPStan, level max
make cs-fix     # fix the coding style
make sh         # shell in the backend container
make console c="debug:router"
make mongo-shell
make reset      # fresh database and demo data
```

`make up` / `docker compose up` run the **production** images: Next.js standalone server and FrankenPHP in worker mode (compiled config, OPcache without file checks), both as non-root users. `make dev` layers [`docker-compose.dev.yml`](docker-compose.dev.yml) on top for development (`next dev` with hot reload, sources bind-mounted).

To step-debug, set `XDEBUG_MODE=debug` in `.env`, run `make dev`, and send requests with the `XDEBUG_SESSION` cookie or query parameter.

### Tests

Three levels, all in Docker:

| Level | Tool | What | Count |
|---|---|---|---|
| Backend | PHPUnit | domain rules, security, every endpoint through the real kernel and database | 74 tests, ~93 % lines |
| Frontend | Jest + Testing Library | API client and error mapping, validation schemas, redirect guard, JWT expiry, pagination, seat levels, translations, login form, session card, pagination component | 85 tests |
| End to end | Playwright | the real production stack in Chrome, **desktop and mobile**: sign-in redirects, httpOnly cookie, logout, registration, booking then cancelling, pagination and filter, profile update, French/English | 20 tests |

**Backend**

- **Unit** (`tests/Unit`): domain invariants, the ownership voter, the user provider, error mapping.
- **Functional** (`tests/Functional`): every endpoint through the real HTTP kernel, security and MongoDB: authentication and token edge cases, validation, admin rights, ownership, full / already booked / already started sessions, capacity changes, cancellations, seat counters, the OpenAPI document and the demo-data command.

Functional tests run against a dedicated `ets_test` database, emptied before each test; the test base class refuses to run against any database not named `*_test`. Time-dependent rules use a mocked clock.

**Frontend**

- **Jest** covers the logic and the interactive client components, with the real French catalog (`src/**/__tests__`). Async Server Components are covered by the end-to-end tests, as recommended by Next.js.
- **Playwright** (`frontend/e2e`) runs in its own container on the Compose network. Each test signs up its own user and acts as a distinct visitor, so the suite can run repeatedly against the demo data.

### Continuous integration

[`.github/workflows/ci.yml`](.github/workflows/ci.yml) runs three jobs, in the same containers as local development:

- **backend**: coding style, static analysis, tests with coverage, dependency audit, production image build;
- **frontend**: ESLint, Prettier, type check, Jest with coverage, dependency audit;
- **e2e**: starts the production stack exactly like a reviewer would, then runs Playwright (report uploaded on failure).

---

## Project structure

```
.
├── docker-compose.yml          # production-like stack (what reviewers run)
├── docker-compose.dev.yml      # development overrides
├── Makefile                    # developer shortcuts
├── docker/mongo/               # replica set bootstrap, least-privilege app user
├── docs/                       # architecture.md (design decisions), screenshots
├── frontend/                   # Next.js app
│   ├── Dockerfile              # deps / dev / build / prod (standalone) / e2e stages
│   ├── messages/{fr,en}.json   # translations (typed: a missing key fails the build)
│   ├── e2e/                    # Playwright tests
│   └── src/
│       ├── app/[locale]/       # routes: (auth) login, register · (app) reservations, sessions, account
│       ├── features/           # one folder per domain: auth, sessions, reservations, account
│       │                       #   queries.ts (server reads) · actions.ts (Server Actions)
│       │                       #   schemas.ts (zod) · components/
│       ├── components/         # layout (header, navigation), form fields, ui (shadcn)
│       ├── lib/                # API client and errors, session cookie, validation, formatting
│       ├── i18n/               # locales, routing, request config
│       └── proxy.ts            # locale routing + optimistic auth redirects
└── backend/                    # Symfony API
    ├── Dockerfile              # base / dev / prod stages, FrankenPHP
    ├── docker/frankenphp/      # Caddyfile, php.ini, entrypoint
    ├── config/                 # security, JWT, OpenAPI, rate limits…
    ├── src/
    │   ├── Controller/         # thin HTTP layer + OpenAPI attributes
    │   ├── Dto/                # validated request payloads, response models
    │   ├── Service/            # business rules (booking, accounts, sessions)
    │   ├── Repository/         # MongoDB queries, atomic seat updates
    │   ├── Document/           # MongoDB documents (User, TestSession, Reservation)
    │   ├── Security/           # user provider, ownership voter
    │   ├── EventSubscriber/    # RFC 9457 errors, JWT responses
    │   ├── Exception/          # business rule violations (HTTP status + code)
    │   ├── Mongo/              # transaction runner, driver error helpers
    │   └── Command/            # app:seed demo data
    └── tests/{Unit,Functional}
```

The request flow is always **Page / Server Action → API client → Controller → DTO (validated) → Service → Repository → MongoDB**. Controllers hold no business logic, the domain never builds HTTP responses, and the frontend never decides a business rule on its own: it only shows what the API answers.

---

## Design decisions

The main choices and their trade-offs are explained in [docs/architecture.md](docs/architecture.md), including:

- the frontend architecture: server-side API access (BFF), httpOnly cookie, Cache Components and streaming, i18n, design system;
- how bookings stay correct under concurrency (atomic conditional updates, transactions, unique index);
- why JWTs identify users by id, not email;
- why `date` and `heure` are a single UTC instant;
- the security measures (least privilege, throttling, headers, error hygiene);
- runtime choices: FrankenPHP worker mode, PHP 8.5 rather than 8.6.
