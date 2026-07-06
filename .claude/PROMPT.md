# Prompt: Vending Machine — Production Service (DDD Backend + Thin Nuxt Frontend)

You are pair-programming with a senior engineer on a new production application: a vending machine service that a team will maintain and extend for years. We work in **phases**: complete one phase, stop, and wait for my confirmation before the next (I commit manually after each phase). **Everything is written in English**: code, identifiers, comments, docblocks, tests, documentation, commit message suggestions, UI copy, and error messages — no Spanish anywhere in the repository, even if I address you in Spanish. The project name is `vending-machine`.

The backend is the core of the system and must stand on its own. The frontend is a deliberately thin client over the API.

## Repository layout (monorepo — strict)

```
/                      # root: orchestration and docs only, no framework code
  docker-compose.yml
  Makefile
  CLAUDE.md
  README.md
  docs/                # DECISIONS.md and any project documentation
  .github/
  backend/             # the entire Laravel application lives here
    src/               # Domain / Application / Infrastructure (see Part A)
    app/  routes/  tests/  composer.json  ...
  frontend/            # the entire Nuxt application lives here
```

Never place framework files (composer.json, package.json, artisan, nuxt.config) at the repository root. The root Makefile wraps docker compose commands that execute inside the `backend` and `frontend` services.

## The problem

Model a vending machine:

- Accepts coins: 0.05, 0.10, 0.25, 1.00
- Products: Water (0.65), Juice (1.00), Soda (1.50), each with stock
- Actions: insert coin, RETURN-COIN (returns the exact coins inserted so far), GET-{PRODUCT} (vends item + change if overpaid), SERVICE (a technician sets available change coins and item stock)
- The machine tracks: item stock/price/selector, available change (count per coin denomination), currently inserted coins

Acceptance examples (must become automated tests):
1. `1, 0.25, 0.25, GET-SODA → SODA`
2. `0.10, 0.10, RETURN-COIN → 0.10, 0.10`
3. `1, GET-WATER → WATER, 0.25, 0.10`

---

# PART A — Backend (Laravel 11+, hexagonal + DDD)

Laravel is only the **delivery mechanism**.

```
backend/src/
  Domain/          # Pure PHP. Zero Laravel/framework dependencies.
  Application/     # Use cases (command handlers), DTOs, ports.
  Infrastructure/  # Laravel: controllers, persistence adapters, service providers.
```

Configure PSR-4 autoloading for `backend/src/` alongside the standard Laravel `app/` (keep `app/` minimal). Add a dependency-direction guard (Deptrac or Pest arch tests): Domain depends on nothing; Application only on Domain; Infrastructure on both.

### Domain layer

- `Money` value object backed by **integer cents** (never floats). Immutable, comparison and arithmetic methods.
- `Coin` enum: FIVE_CENTS, TEN_CENTS, TWENTY_FIVE_CENTS, ONE_UNIT (values in cents: 5, 10, 25, 100).
- `CoinCollection` value object: counts per denomination, add/subtract, total value, immutable operations.
- `Product` entity: selector (WATER/JUICE/SODA), price (Money), stock. Adding a new product must require **no changes to domain logic** — products are data, not code branches.
- `VendingMachine` aggregate root holding: product catalog/stock, machine coin inventory, inserted coins for the current transaction. All invariants enforced in the aggregate — no anemic model.
- `ChangeCalculator` domain service: computes change from a **finite** coin inventory (greedy descending by denomination, correctly failing when exact change cannot be formed — never assume infinite coins).
- Business rules with dedicated domain exceptions: unknown selector, out of stock, insufficient credit, cannot form exact change.
- **Decisions to implement and document**: when change cannot be given, the sale is refused and the customer's credit is preserved. Inserted coins join the machine's coin inventory only when a sale completes. RETURN-COIN returns the exact coins inserted.
- Domain events (`ProductVended`, `CoinsReturned`) recorded by the aggregate — show the extension point, no full event bus needed.

### Application layer

Command + handler per use case: `InsertCoin`, `ReturnCoins`, `PurchaseProduct`, `ServiceMachine`. Plus a query for machine state. `VendingMachineRepository` as a port. Handlers orchestrate only: load → invoke behavior → persist. No business logic in handlers.

### Infrastructure layer

- REST API: insert coin, return coins, purchase, service, current state. Thin controllers; domain exceptions mapped to proper HTTP status codes (422/409/404) with clear JSON error bodies. CORS configured for the frontend dev server.
- Two repository implementations: `InMemoryVendingMachineRepository` (tests) and a persistent one (justify the storage strategy in DECISIONS.md). Bind via service provider.
- Request validation at the HTTP boundary, independent of domain validation.

### Testing

- **Unit (Domain)**: Money, CoinCollection, ChangeCalculator edge cases (no change possible, exact change, empty inventory), all VendingMachine rejection paths.
- **Application**: each handler against the in-memory repository.
- **Feature/HTTP**: the 3 acceptance examples end-to-end, plus error responses.
- **Architecture tests**: layer dependency rules.
- PHPUnit or Pest (pick one, justify). Tests must read as documentation of the business rules.

---

# PART B — Frontend (Nuxt 3, deliberately thin)

A single-page retro **pixel-art** vending machine. Simplicity is a feature: every file must be explainable in one sentence. If a file needs a paragraph, it is too complex.

### Architectural rule: the wallet is client-side only

The user has a **wallet** (coin purse) with a count per denomination. The wallet does **not** exist in the backend — the machine's domain begins when a coin enters the slot; it knows nothing about the customer's pocket. The wallet is pure client state. Inserting a coin decrements the wallet locally and calls the insert-coin endpoint; returned change and RETURN-COIN refunds go back into the wallet. A "refill wallet" button resets it to a default set of coins. Document this boundary decision in DECISIONS.md (frontend section): it is a bounded-context statement, not a shortcut.

### Structure (hard limits)

- `composables/useVendingMachine.ts`: wraps the API, exposes machine state (credit, products/stock, tray/dispensed log), and the actions (insert, purchase, return, service). All fetch logic lives here.
- `composables/useWallet.ts`: wallet state (counts per denomination), insert/receive/refill logic, total value.
- Presentational components only, props + emits, zero business logic: `MachineDisplay`, `ProductSlot`, `CoinButton`, `Tray`, `WalletPanel`, `ServicePanel`.
- **Forbidden**: Pinia or any store, frontend service layers, repositories, factories, DTO mappers, speculative abstractions. TypeScript kept simple (plain interfaces for API responses, nothing clever).

### UI

- Layout: the machine (display with credit + message, three product slots with price/stock/"missing amount" hint, dispense tray, RETURN COIN and SERVICE buttons) plus a side panel with the wallet (coin buttons with counts, total, refill) and a "backpack" list of purchased items. All UI copy in English.
- Pixel-art aesthetic implemented **in CSS**: a small set of CSS variables for the palette, a pixel font (e.g. "Press Start 2P" via @fontsource or Google Fonts), `image-rendering: pixelated`, chunky borders/box-shadows for the bevel effect. Emojis are fine as product icons. No canvas, no sprite engines, no animation libraries; CSS transitions only.
- Currency display: use a neutral credit symbol or plain numbers with 2 decimals (e.g. `0.65 cr`). Do **not** use ¥ (yen has no decimal subunits) or any real currency mismatched with the amounts.
- The SERVICE panel: a simple form to set stock per product and coin counts, calling the service endpoint.
- Handle and display backend errors honestly (out of stock, insufficient credit, cannot give change) as messages on the machine display.

---

# Tooling & delivery

- **Everything runs through docker-compose — no local PHP, Composer, or Node required on the host.** Services: `app` (PHP 8.3+ backend), `frontend` (Node 20+ / Nuxt), plus database if the persistent repository needs one. Composer install and npm install happen in the image build or an init step; the whole stack must come up with `docker compose up -d --build` and be testable with one more command.
- All tooling is invoked inside containers (`docker compose exec app composer test`, etc.). Provide a `Makefile` with short targets (`make up`, `make test`, `make stan`, `make cs`, `make front`) wrapping the compose commands, and document them in the README.
- Composer scripts: `test`, `stan` (PHPStan level max on `backend/src/`), `cs` (Pint or php-cs-fixer).
- `README.md`: requirements, how to run, how to test, API endpoints with example curl calls, brief architecture overview with a diagram (ASCII or Mermaid), and a short note on the frontend's deliberate thinness and the client-side wallet decision.
- `docs/DECISIONS.md`: ADR-style notes (integer cents, change-refusal policy, when inserted coins join the change pool, repository strategy, greedy algorithm and its limits, why hexagonal, wallet as client-only state). Include alternatives considered and why they were rejected.

# Phases (stop after each one)

1. **Skeleton**: Laravel project, `src/` structure, autoloading, Docker (backend), composer scripts, empty test suites green.
2. **Domain core**: Money, Coin, CoinCollection, ChangeCalculator + full unit tests.
3. **Aggregate**: Product, VendingMachine with all invariants and exceptions + unit tests.
4. **Application**: commands, handlers, repository port, in-memory implementation + tests.
5. **Infrastructure**: HTTP API, persistent repository, exception mapping, CORS + feature tests (including the 3 acceptance examples).
6. **Backend polish**: architecture tests, PHPStan clean, DECISIONS.md (backend), README draft.
7. **Frontend scaffold**: Nuxt project, docker-compose integration, the two composables wired to the real API, unstyled but functional page.
8. **Frontend UI**: pixel-art styling, components, wallet panel, service panel, error display. DECISIONS.md (frontend), README final.

At the end of each phase: run the full test suite and static analysis (backend phases), summarize what was built and the key design decisions with their trade-offs, propose a **commit plan** (logical groups of files with a Conventional Commit message for each, in English, e.g. `feat(domain): add ChangeCalculator with finite coin inventory`) that I will execute manually, and then **stop and wait**. Never run git commands yourself. I work on a branch per phase and merge via pull request after my own code review, so also include a short PR description draft: goal of the phase, key decisions, and how to verify.