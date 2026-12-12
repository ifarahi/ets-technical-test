# ETS — Language Test Session Booking

A web application to book seats in language test sessions: candidates sign up, browse upcoming sessions, book and cancel seats, and manage their account.

| Layer | Stack |
|---|---|
| API | **Symfony 8.2** on **PHP 8.5**, served by **FrankenPHP** in worker mode |
| Database | **MongoDB 9.0** (replica set, multi-document transactions), Doctrine MongoDB ODM |
| Auth | JWT (LexikJWTAuthenticationBundle), RS256 key pair |
| Docs | OpenAPI 3 / Swagger UI (NelmioApiDocBundle) |
| Quality | PHPUnit 13 · PHPStan (level max) · PHP-CS-Fixer · GitHub Actions |
| Frontend | Next.js / React — *in progress* |

---

## Quick start

Only **Docker** (with Compose v2) is required. Nothing runs on the host.

```bash
git clone <repository-url> ets && cd ets
docker compose up -d --build --wait
```

| What | Where |
|---|---|
| API | http://localhost:8000/api |
| Swagger UI | http://localhost:8000/api/docs |
| OpenAPI document | http://localhost:8000/api/docs.json |
| Health check | http://localhost:8000/api/health |

Demo data is loaded on the first start (49 upcoming sessions, a few reservations):

| Role | Email | Password |
|---|---|---|
| Candidate | `candidate@ets.test` | `Candidate#2026` |
| Administrator | `admin@ets.test` | `Admin#2026` |

**Try it in Swagger UI:** open `/api/docs`, run `POST /api/auth/login` with an account above, click **Authorize** and paste the `token`.

Or with curl:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/auth/login -H 'Content-Type: application/json' \
  -d '{"email":"candidate@ets.test","password":"Candidate#2026"}' | jq -r .token)

curl -s "localhost:8000/api/sessions?page=1&limit=5&language=fr" -H "Authorization: Bearer $TOKEN" | jq
```

Stop with `docker compose down` (add `--volumes` to delete the data).

---

## Configuration

Every setting has a working local default, so no configuration is needed to run the project. To change one, copy [`.env.example`](.env.example) to `.env`; each variable is documented there (ports, MongoDB credentials, JWT passphrase and lifetime, CORS origins, demo data).

Secrets never live in the repository: `.env` is git-ignored, the JWT key pair is generated on first start into a Docker volume, and the committed `backend/.env` only holds non-secret defaults.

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
make dev        # development stack: sources mounted, changes live, Xdebug available
make qa         # what CI runs: coding style + static analysis + tests
make test       # PHPUnit
make coverage   # PHPUnit with an HTML coverage report (backend/var/coverage)
make stan       # PHPStan, level max
make cs-fix     # fix the coding style
make sh         # shell in the backend container
make console c="debug:router"
make mongo-shell
make reset      # fresh database and demo data
```

`make up` / `docker compose up` run the **production** image (worker mode, compiled config, OPcache without file checks, non-root user). `make dev` layers [`docker-compose.dev.yml`](docker-compose.dev.yml) on top for development.

To step-debug, set `XDEBUG_MODE=debug` in `.env`, run `make dev`, and send requests with the `XDEBUG_SESSION` cookie or query parameter.

### Tests

**74 tests, ~93 % line coverage**, ~5 s.

- **Unit** (`tests/Unit`): domain invariants, the ownership voter, the user provider, error mapping.
- **Functional** (`tests/Functional`): every endpoint through the real HTTP kernel, security and MongoDB: authentication and token edge cases, validation, admin rights, ownership, full / already booked / already started sessions, capacity changes, cancellations, seat counters, the OpenAPI document and the demo-data command.

Functional tests run against a dedicated `ets_test` database, emptied before each test; the test base class refuses to run against any database not named `*_test`. Time-dependent rules use a mocked clock.

### Continuous integration

[`.github/workflows/ci.yml`](.github/workflows/ci.yml) runs coding style, static analysis, tests with coverage (uploaded as an artifact), a dependency vulnerability audit, and a production image build, in the same containers as local development.

---

## Project structure

```
.
├── docker-compose.yml          # production-like stack (what reviewers run)
├── docker-compose.dev.yml      # development overrides
├── Makefile                    # developer shortcuts
├── docker/mongo/               # replica set bootstrap, least-privilege app user
├── docs/architecture.md        # design decisions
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

The request flow is always **Controller → DTO (validated) → Service → Repository → MongoDB**. Controllers hold no business logic, and the domain never builds HTTP responses.

---

## Design decisions

The main choices and their trade-offs are explained in [docs/architecture.md](docs/architecture.md), including:

- how bookings stay correct under concurrency (atomic conditional updates, transactions, unique index);
- why JWTs identify users by id, not email;
- why `date` and `heure` are a single UTC instant;
- the security measures (least privilege, throttling, headers, error hygiene);
- runtime choices: FrankenPHP worker mode, PHP 8.5 rather than 8.6.
