# vending-machine

A vending machine service: a DDD/hexagonal PHP backend with a REST API, and
a deliberately thin, pixel-art Nuxt frontend. The machine accepts
coins, vends products with change, returns inserted coins, and exposes a
technician SERVICE operation to set stock and available change.

## Requirements

Docker and Docker Compose. Nothing else — no local PHP, Composer, or Node.
Every command runs inside containers, wrapped by the root `Makefile`.

## Run

```sh
make up        # build and start the stack
```

The API is served at `http://localhost:8000/api` and the frontend at
`http://localhost:3000`. The stack is three services: the PHP backend (`app`),
the Nuxt dev server (`frontend`), and PostgreSQL 16 (`db`), which stores its
data in a named volume — machine state survives container restarts. The
backend waits for the database healthcheck before booting and running
migrations.

| Command     | What it does                                        |
| ----------- | --------------------------------------------------- |
| `make up`   | `docker compose up -d --build`                      |
| `make down` | stop the stack                                      |
| `make test` | backend test suite (Unit, Feature and Arch)         |
| `make stan` | PHPStan, level max, on `backend/src/`               |
| `make cs`   | code style check (Pint)                             |
| `make docs` | regenerate the API docs (Scribe) into `public/docs` |
| `make front`| frontend dev server, attached (`http://localhost:3000`) |

## API

All monetary amounts are **integer cents** (65 = 0.65). Accepted coin
denominations: `5`, `10`, `25`, `100`.

**Interactive docs.** A generated reference (built with
[Scribe](https://scribe.knuckles.wtf/laravel)) is served alongside the API at
`http://localhost:8000/docs`, with a machine-readable
[OpenAPI spec](http://localhost:8000/docs/openapi.yaml) and a
[Postman collection](http://localhost:8000/docs/collection.json). It is
committed under `backend/public/docs`; run `make docs` to regenerate it after
changing an endpoint. The reference below is the concise, hand-written summary.

### Machine state

```sh
curl http://localhost:8000/api/machine
```

```json
{
    "creditInCents": 0,
    "products": [
        { "selector": "WATER", "priceInCents": 65, "stock": 5 },
        { "selector": "JUICE", "priceInCents": 100, "stock": 5 },
        { "selector": "SODA", "priceInCents": 150, "stock": 5 }
    ],
    "insertedCoins": { "5": 0, "10": 0, "25": 0, "100": 0 },
    "coinInventory": { "5": 10, "10": 10, "25": 10, "100": 0 }
}
```

### Insert a coin

```sh
curl -X POST http://localhost:8000/api/machine/coins \
    -H "Content-Type: application/json" \
    -d '{"coin": 25}'
```

Returns `204 No Content`. The coin is held in escrow (`insertedCoins`) and
counts toward `creditInCents`; it joins the machine's change inventory only
when a sale completes.

### Return inserted coins (RETURN-COIN)

```sh
curl -X POST http://localhost:8000/api/machine/coins/return
```

```json
{ "returnedCoins": [10, 10] }
```

Returns the exact coins inserted so far, not equivalent value.

### Purchase a product (GET-{PRODUCT})

```sh
curl -X POST http://localhost:8000/api/machine/purchase \
    -H "Content-Type: application/json" \
    -d '{"selector": "WATER"}'
```

```json
{ "product": "WATER", "changeInCents": [25, 10] }
```

Vends the product and returns change coins if the customer overpaid.

### Service the machine (technician)

```sh
curl -X PUT http://localhost:8000/api/machine/service \
    -H "Content-Type: application/json" \
    -d '{
        "coinInventory": { "5": 20, "10": 20, "25": 20, "100": 0 },
        "stockBySelector": { "WATER": 9, "SODA": 5 }
    }'
```

Returns `204 No Content`. Replaces the change inventory and sets stock for
the given selectors (others keep their stock). The customer's escrowed coins
are untouched.

### Error contract

Business rejections respond with `{ "error": CODE, "message": text }`:

| Status | `error`                    | When                                            |
| ------ | -------------------------- | ----------------------------------------------- |
| 404    | `UNKNOWN_PRODUCT_SELECTOR` | no product behind the selector                  |
| 409    | `PRODUCT_OUT_OF_STOCK`     | stock is zero; credit is preserved              |
| 409    | `CANNOT_FORM_EXACT_CHANGE` | inventory cannot form the change; sale refused, credit preserved |
| 422    | `INSUFFICIENT_CREDIT`      | credit below the product price                  |
| 422    | `UNACCEPTED_COIN`          | denomination the machine does not accept        |

Malformed requests (missing/mistyped fields) are rejected with `422` and
Laravel's standard validation body before any use case runs.

## Architecture

Laravel is the delivery mechanism only. The business rules live in plain PHP
under `backend/src/`, with a strict dependency direction that is enforced by
an architecture test suite on every `make test`:

```mermaid
graph LR
    subgraph Infrastructure
        C[Controllers / Requests] --> H
        P[DatabaseVendingMachineRepository] -. implements .-> PORT
    end
    subgraph Application
        H[Command handlers] --> A
        H --> PORT[VendingMachineRepository port]
    end
    subgraph Domain
        A[VendingMachine aggregate] --> V[Money / Coin / CoinCollection]
        A --> S[ChangeCalculator]
    end
```

- **Domain** (`src/Domain`) — pure PHP, zero framework imports. The
  `VendingMachine` aggregate enforces every invariant; `Money` is integer
  cents; `ChangeCalculator` computes change from a finite coin inventory;
  business-rule violations are dedicated domain exceptions.
- **Application** (`src/Application`) — one command + handler per use case
  (insert coin, return coins, purchase, service) plus a state query. Handlers
  orchestrate only: load → invoke the aggregate → persist through the
  repository port.
- **Infrastructure** (`src/Infrastructure`) — thin invokable controllers,
  request validation at the HTTP boundary, exception-to-HTTP mapping, and two
  repository adapters (persistent single-row snapshot in PostgreSQL, and
  in-memory for tests). The database adapter wraps every load-modify-save
  cycle in a transaction with `SELECT ... FOR UPDATE`, so concurrent
  requests serialize on the machine instead of overwriting each other.

The reasoning behind each decision — integer cents, the change-refusal
policy, coin escrow, the greedy algorithm and its limits, the snapshot
repository, Pest — is recorded in [docs/DECISIONS.md](docs/DECISIONS.md).

## Testing

```sh
make test   # Unit + Feature + Arch
make stan   # PHPStan level max on backend/src/
```

- **Unit** — domain value objects, `ChangeCalculator` edge cases, every
  aggregate rejection path, and each application handler against the
  in-memory repository.
- **Feature** — the API over HTTP against the real persistence path: a
  dedicated `vending_test` database in the same PostgreSQL service, so the
  tested engine is the production one. Includes the three acceptance
  examples from the problem statement, the full error contract, and state
  surviving across separate HTTP requests.
- **Arch** — the dependency rules above, executable.

## Repository layout

```
backend/             # the entire Laravel application (src/ holds the three layers)
frontend/            # the Nuxt application (composables + single page)
docs/                # DECISIONS.md — architecture decision records
docker-compose.yml   # service definitions (app backend + frontend Nuxt + db PostgreSQL)
Makefile             # docker compose wrappers
```

## Frontend

A single-page, retro **pixel-art** vending machine ("TOKYO VENDO"). Run it with
`make front` (or `make up`) and open `http://localhost:3000`.

The frontend is deliberately thin. All logic lives in two composables:

- `useVendingMachine` — the only place that talks to the API. It exposes the
  machine state, the dispense tray, the display message, and one action per
  endpoint (insert, purchase, return, service), routing backend errors straight
  onto the display.
- `useWallet` — the customer's coin purse.

Everything visible is a **presentational component** (props in, events out, no
business logic): `MachineDisplay`, `ProductSlot`, `CoinButton`, `Tray`,
`WalletPanel`, `Backpack`, and a `ServicePanel` drawer. `app.vue` is the only
composition point. There are no stores, no service layers, no factories.

It runs as a SPA (`ssr: false`): the browser is the only API consumer, so a
single public API base URL suffices (`NUXT_PUBLIC_API_BASE`, defaulting to
`http://localhost:8000/api`).

Two decisions worth calling out (full rationale in
[docs/DECISIONS.md](docs/DECISIONS.md), ADR-009–012):

- **The wallet is client-side state only.** The machine's domain begins when a
  coin enters the slot and knows nothing about the customer's pocket;
  `POST /machine/coins` is the boundary. A bounded-context decision, not a
  shortcut.
- **Neutral credit units.** Amounts display as `0.65 cr`, never a real currency
  symbol — `¥` has no decimal subunit and any real currency would mismatch the
  amounts.

The pixel-art look is pure CSS (a small palette of CSS variables, chunky bevels,
`Press Start 2P` + `VT323` from Google Fonts) with no UI or animation libraries
and no added npm dependencies.
