# Architecture Decision Records

Decisions that shape the system, in the order they were made. Each entry records
the context, the decision, the alternatives that were considered, and the
trade-offs we accepted. ADR-001–008 cover the backend; ADR-009–012 cover the
Nuxt frontend; ADR-013 covers the API documentation tooling.

---

## ADR-001: Money is integer cents

**Context.** The machine handles prices (0.65, 1.00, 1.50) and coin values
(0.05, 0.10, 0.25, 1.00). Monetary arithmetic must be exact: a change
calculation that is off by one cent is a correctness bug, not a rounding
detail.

**Decision.** Every monetary amount in the system is an integer number of
cents, wrapped in the immutable `Money` value object
(`backend/src/Domain/ValueObject/Money.php`). Floats for money are forbidden
everywhere, including tests and the API wire format (`priceInCents`,
`creditInCents`, `changeInCents`).

**Alternatives considered.**
- *Floats* — rejected: binary floating point cannot represent 0.10 exactly;
  accumulation and comparison bugs are inevitable.
- *Decimal strings / arbitrary-precision libraries* — rejected: the domain
  only ever needs whole cents, so arbitrary precision buys nothing and costs a
  dependency and noisier code.

**Trade-offs.** Display formatting (65 → "0.65") becomes a presentation
concern, which is where it belongs anyway.

---

## ADR-002: Hexagonal architecture, Laravel as delivery mechanism only

**Context.** The service will be maintained and extended by a team over
years. Business rules must be testable, reviewable, and evolvable without
framework knowledge or a booted framework.

**Decision.** The code lives in three layers under `backend/src/` with a
strict dependency direction — Domain ← Application ← Infrastructure:

- `Domain/` is pure PHP: value objects, the `VendingMachine` aggregate, the
  `ChangeCalculator` domain service, domain events and exceptions. Zero
  framework imports.
- `Application/` holds one command + handler per use case and the
  `VendingMachineRepository` port. Handlers only orchestrate: load → invoke
  aggregate behavior → persist.
- `Infrastructure/` is the only layer that knows Laravel: invokable
  controllers, form requests, the persistence adapters, and the service
  provider that binds the port.

Invariants live in the aggregate — controllers and handlers contain no
business logic.

**Alternatives considered.**
- *Standard Laravel MVC (Eloquent models + fat controllers)* — rejected:
  business rules end up welded to the framework and the database schema, and
  unit-testing them requires booting the framework.
- *Full CQRS/event sourcing* — rejected as overkill; see ADR-006. Domain
  events (`ProductVended`, `CoinsReturned`) are recorded by the aggregate as
  an extension point, without an event bus.

**Trade-offs.** More files and some ceremony (commands, ports, DTOs) for a
small domain. Accepted: the structure is what keeps the domain testable in
milliseconds and lets Laravel be upgraded — or replaced — without touching
business rules. The dependency direction is enforced by the Pest architecture
suite (ADR-008), not by convention alone.

---

## ADR-003: When change cannot be formed, the sale is refused and credit is preserved

**Context.** The machine holds a finite coin inventory. A customer can
overpay for a product at a moment when the inventory cannot produce the exact
change (e.g. pay 100 cents for WATER at 65 when the machine has no small
coins).
Something must give: the sale, the change, or the customer's money.

**Decision.** The purchase is refused with a `CannotFormExactChange` domain
exception (HTTP 409). Nothing changes: stock is untouched and the customer's
inserted coins remain in escrow, so they can add coins, pick another product,
or press RETURN-COIN and get exactly what they put in. The vending machine
never keeps money it has not earned.

**Alternatives considered.**
- *Short-changing (vend and keep the difference)* — rejected: silently
  confiscating money is not acceptable behavior, in a machine or in code.
- *Refusing overpayment upfront (exact amount only)* — rejected: it degrades
  the machine's usefulness in the common case where change *is* available.

**Trade-offs.** A customer with enough credit can still be refused, which is
surprising until explained — so the API says it explicitly with a dedicated
error code (`CANNOT_FORM_EXACT_CHANGE`), and the sale can be retried after a
technician refills change via SERVICE.

---

## ADR-004: Inserted coins are escrowed until a sale completes

**Context.** The machine must answer two questions at any moment: how much
credit does the current customer have, and which physical coins leave the
machine when they press RETURN-COIN?

**Decision.** Coins inserted during a transaction are held in a separate
escrow (`insertedCoins`), distinct from the machine's change inventory
(`coinInventory`). They join the change inventory only when a sale completes.
RETURN-COIN hands back the exact coins inserted — not equivalent value — which
is both the honest behavior and the only one that requires no change
calculation.

**Alternatives considered.**
- *Merging coins into the inventory on insertion* — rejected: RETURN-COIN
  would then need to compute a refund from the shared inventory, which can
  fail (no suitable coins) and can hand back different denominations than
  were inserted. It also blurs an accounting line: escrowed coins are not the
  machine's money.

**Trade-offs.** Change for a purchase is computed from the pre-transaction
inventory only, so the coins the customer just inserted cannot be used as
their own change. That marginally increases `CANNOT_FORM_EXACT_CHANGE`
refusals; in exchange, refunds are trivially correct and every coin in the
machine has an unambiguous owner at all times.

---

## ADR-005: Greedy change calculation over a finite inventory

**Context.** Change must be computed from the coins the machine actually
holds — never from an assumed infinite supply.

**Decision.** `ChangeCalculator` walks denominations from highest to lowest,
taking `min(needed, available)` of each, and throws `CannotFormExactChange`
if a remainder survives. The inventory is finite and the algorithm respects
it.

**Known limit, accepted deliberately.** Greedy is not exhaustive. It can miss
solutions that require skipping a high denomination: forming 30 cents from
{1×25, 3×10} fails (greedy takes the 25, then cannot finish) even though
10+10+10 works. When greedy fails, the sale is refused per ADR-003 — the
customer never loses money, the machine only loses a sale it could
theoretically have made.

**Alternatives considered.**
- *Dynamic programming / exhaustive search* — finds every formable amount,
  but the code is an order of magnitude harder to review for a marginal gain
  that only materializes in pathological inventories. Rejected for now;
  `ChangeCalculator` is a self-contained domain service, so swapping the
  algorithm later touches exactly one class and its tests.

**Trade-offs.** Occasional refusable-but-formable change situations, in
exchange for an implementation that is obviously correct at a glance.

---

## ADR-006: Persistence as a single-row snapshot in PostgreSQL

*Amended when the storage engine moved from embedded sqlite to PostgreSQL.
The single-row snapshot design and its rationale are unchanged; what changed
is the engine and the concurrency guarantee.*

**Context.** The API serves one physical machine. The aggregate is small
(three products, four coin denominations, one escrow) and is always loaded
and saved as a whole — there is no query that needs to see inside it.
Concurrent requests (two buyers, a buyer and a technician) hit the same
aggregate, so the storage layer must not let one request silently overwrite
another.

**Decision.** `DatabaseVendingMachineRepository` stores the machine as one
row (fixed id 1) in a `vending_machine` table with three JSON columns —
`products`, `coin_inventory`, `inserted_coins` — that map one-to-one to the
arguments of `VendingMachine::reconstitute()`. It uses Laravel's query
builder over PostgreSQL 16, which runs as a dedicated `db` service in
docker-compose with a named volume and a `pg_isready` healthcheck that the
backend waits on. The first `get()` provisions the default machine
(`DefaultMachine::create()`), so production boots and fresh test databases
share one bootstrap path. Deserialization is defensive and fails loudly on a
corrupt row. A second adapter, `InMemoryVendingMachineRepository`, backs the
application-layer tests; both implement the `VendingMachineRepository` port
and the service provider binds the database one.

**Concurrency.** The load-modify-save cycle is pessimistically locked, and
the lock lives entirely in the adapter — the port signature, the handlers
and the domain know nothing about it. In its default locking mode the
adapter opens a transaction in `get()` and reads the row with
`SELECT ... FOR UPDATE`; `save()` writes the snapshot and commits.
Concurrent command requests therefore serialize on the machine row: the
second buyer's `get()` blocks until the first purchase commits, then sees
the decremented stock and is refused by the aggregate if the last unit is
gone — instead of both requests vending it (the last-write-wins race this
ADR originally accepted). If a domain rule aborts the cycle between `get()`
and `save()`, nothing has been written; the next locking `get()` rolls the
abandoned transaction back before starting its own, so the adapter
self-heals on long-lived runtimes instead of trusting process-per-request
connection teardown (and the binding is request-scoped for the same
reason). The read-only state query is wired (via a contextual binding in
the service provider) to a lock-free instance of the same adapter, so
polling the machine never opens a transaction nor queues behind a purchase.

**Alternatives considered.**
- *Normalized Eloquent models (products table, coins table, …)* — rejected:
  it invites querying and mutating fragments of the aggregate around its
  invariants, and drags Active Record into the reconstitution path. The
  snapshot keeps the aggregate the only writer of its own state.
- *Event sourcing* — the domain already records events, so it is a natural
  fit on paper. Rejected: replay, versioning and projections are real
  operational costs, unjustified for state this small. The events remain as
  the extension point.
- *File/cache storage* — rejected: a relational engine through the same port
  provides transactions and row locks for free, and a trivial path to
  multiple machines if they multiply (add a `machine_id` to the snapshot).
- *Keeping embedded sqlite* — rejected once the write race had to close:
  sqlite serializes at whole-database granularity with busy-timeout
  semantics rather than row locks, and a dedicated database service is the
  realistic production shape for a network-facing API anyway.
- *Optimistic locking (version column + retry)* — rejected: correct, but it
  pushes conflict handling onto every caller as retries or 409 responses.
  For an aggregate whose contention window is a few milliseconds of
  request handling, blocking on a row lock is invisible to callers and
  simpler to reason about.

**Trade-offs.** JSON columns are opaque to SQL — acceptable because no use
case queries inside the aggregate. Command requests hold the row lock for
the duration of a request's load-modify-save cycle, so they serialize even
when they would not conflict — for one physical machine that serialization
is exactly the desired behavior, not a bottleneck. Feature tests now need a
running PostgreSQL; the compose `db` service carries a `vending_test`
database so the tested persistence path is the production one, at the cost
of feature tests only running inside the compose stack.

---

## ADR-007: Pest as the test framework

**Context.** Tests are required to read as documentation of the business 
rules; the framework choice was open.

**Decision.** Pest, on top of its PHPUnit core. `it('refuses the sale ...')`
plus expectation chains reads closest to the rule being documented, and Pest
ships first-class architecture testing (ADR-008), which PHPUnit alone lacks.

**Alternatives considered.**
- *Raw PHPUnit* — rejected only on readability: method-per-test classes bury
  the business language in boilerplate. Nothing is lost — Pest runs on
  PHPUnit, so `phpunit.xml` and CI integration are unchanged.

**Trade-offs.** One more dev dependency and a thin DSL to learn; accepted for
suites that read as specification.

---

## ADR-008: Architecture rules enforced with Pest arch tests, not Deptrac

**Context.** The layer rules in ADR-002 must not erode as the team and the
codebase grow. Prose rules in CLAUDE.md and code review are not enforcement.

**Decision.** `backend/tests/Arch/ArchitectureTest.php` encodes the rules as
a Pest `Arch` suite that runs with every `make test`: the domain uses nothing
outside itself, the application layer uses only the domain and itself,
`Illuminate`/`App` never appear below infrastructure, every file under
`backend/src/` declares strict types, domain exceptions extend the shared
base, and no debug calls survive.

**Alternatives considered.**
- *Deptrac* — the dedicated tool for layer analysis, with finer-grained
  layer definitions. Rejected: it adds a dependency, a config file and a
  separate CI step, while `pestphp/pest-plugin-arch` already ships with Pest
  and expresses every rule we currently have inside the ordinary test run.

**Trade-offs.** Pest's arch expectations have quirks — notably, `not->toUse`
passes vacuously when `expect()` is given an *array* of namespaces, so the
suite keeps one expectation per layer. Each rule was verified to actually
fail against a planted violation before being trusted.

---

## ADR-009: The wallet is client-side state only (a bounded-context line)

**Context.** The customer has a coin purse they draw from to feed the machine.
The obvious question is where that purse lives. It is tempting to model it in the
backend next to the machine, since both hold coins.

**Decision.** The wallet exists only in the frontend
(`frontend/composables/useWallet.ts`): a count per denomination in client state,
with `take` (insert one into the slot), `receive` (change and refunds fall back
in), `refill` (reset to a default set), and a `total`. The backend never sees it.
The machine's domain begins the instant a coin enters the slot: `POST
/machine/coins` is the boundary. Inserting decrements the wallet locally and
calls that endpoint; returned change and RETURN-COIN refunds are pushed back into
the wallet by the page's handlers.

**Alternatives considered.**
- *Model the wallet in the backend* — rejected: it drags the customer's pocket
  into the machine's domain, invents ownership and persistence questions the
  problem never asks (whose wallet? saved where?), and couples a UI convenience
  to the aggregate. The machine has no business knowing what a customer holds
  before they commit a coin.
- *Skip the wallet, type a free amount* — rejected: it loses the physical feel of
  a coin machine and would let the UI insert denominations the machine rejects,
  hiding the `UNACCEPTED_COIN` path instead of demonstrating it.

**Trade-offs.** Wallet state is per-browser and vanishes on reload — correct for
a bounded context that models a pocket, not an account. This is a deliberate
context boundary, not a shortcut: the frontend owns the customer, the backend
owns the machine, and `POST /machine/coins` is the seam between them.

---

## ADR-010: A thin frontend — two composables and presentational components

**Context.** The frontend must exercise every machine flow, but it is explicitly
a thin client over the API, meant to stay obvious for a team to maintain. The
risk is importing backend-shaped ceremony (stores, service layers, DTO mappers)
that this small UI does not need.

**Decision.** All fetch and state logic lives in two composables:
`useVendingMachine` (the only place that talks to the API — machine state, tray,
display message, and one action per endpoint) and `useWallet` (ADR-009).
Everything the user sees is a **presentational component** under
`frontend/components/` — `MachineDisplay`, `ProductSlot`, `CoinButton`, `Tray`,
`WalletPanel`, `Backpack`, `ServicePanel` — taking props and emitting events,
with zero business logic. `app.vue` is the only composition point: it wires the
two composables to the components. The one shared helper, `utils/money.ts`,
formats integer cents for display and nothing more.

**Alternatives considered.**
- *Pinia or a custom store* — rejected: Nuxt's `useState` already gives shared
  reactive state across components for a UI this size; a store is ceremony with
  no payoff and one more concept to learn.
- *A frontend service/repository layer* — rejected: there is exactly one API
  consumer and one backend; an abstraction over `$fetch` would be indirection
  for its own sake. `useVendingMachine` is that seam, and it is one file.

**Trade-offs.** Components cannot reach for global state directly — data flows
down as props and events flow up — which is marginally more wiring in `app.vue`
in exchange for components that are trivial to read, test, and restyle in
isolation. Presentational components do compute *display* hints (e.g. the "NEED
x.xx cr" shortfall on a product), but never rules: the backend remains the sole
authority, and the UI only mirrors it.

---

## ADR-011: Pixel-art in pure CSS, fonts from Google Fonts, no new dependencies

**Context.** The single page is a retro pixel-art vending machine. That look
could pull in a UI kit, a sprite/canvas engine, or an animation library — all
weight the brief explicitly forbids.

**Decision.** The aesthetic is built entirely in CSS: a small palette of CSS
variables in `frontend/assets/css/main.css`, chunky bevels via layered
`box-shadow`, `image-rendering: pixelated` for icon crispness, the page grid and
glow as CSS gradients, and CSS transitions only (a button-press depress, the
display glow). Two pixel typefaces are loaded straight from Google Fonts via a
`<link>` in `nuxt.config.ts` — `Press Start 2P` for chrome, labels, and values,
and `VT323` for the longer, denser strings where `Press Start 2P` becomes
unreadable at small sizes. No npm packages are added. Product icons are emoji.

**Alternatives considered.**
- *A UI/component library* — rejected: it fights a bespoke pixel look more than
  it helps and adds a dependency for widgets we hand-build in a few lines.
- *Canvas / sprite sheets* — rejected: overkill for a static layout, and it
  would put text and controls outside the accessibility tree.
- *Self-hosting the fonts (`@fontsource`)* — a real option that removes the
  runtime CDN dependency, but it adds an npm package, which the brief rules out.

**Trade-offs.** The fonts load from an external host at runtime, so the pixel
faces need network access on first paint (the `monospace` fallback covers the
gap, and `display=swap` avoids blocking). Accepted to honor "no new
dependencies"; swapping to self-hosted fonts later is a one-file change.

---

## ADR-012: Neutral credit units (`cr`), never a real currency symbol

**Context.** The amounts (0.65, 1.00, 1.50; coins 0.05/0.10/0.25/1.00) are
decimal fractions of a unit. A currency symbol has to be chosen for display.

**Decision.** The UI shows a neutral credit unit — `"0.65 cr"`, formatted once in
`utils/money.ts` from the integer cents the API returns. No real currency symbol
appears anywhere.

**Alternatives considered.**
- *`¥` (yen)* — rejected despite the visual reference using it: yen has no
  decimal subunit, so `¥0.65` is nonsense. Any real currency mismatched with
  these amounts is a correctness lie in the UI.
- *`$` / `€`* — rejected: implies a real currency and locale the service does not
  model, and invites locale-formatting expectations the domain never made.

**Trade-offs.** `cr` is unfamiliar at a glance, but it is honest: it names an
abstract credit unit that matches the integer-cent domain (ADR-001) without
importing currency semantics the machine does not have.

---

## ADR-013: API reference generated with Scribe

**Context.** The API is small (five endpoints) but its shape — request bodies,
response payloads, the error contract — is already fully described by the
routes, the form requests, and the feature tests. A hand-written OpenAPI file
would duplicate that and drift from the code. We want a generated, always-in-sync
reference plus a machine-readable spec, without adding business logic or a
runtime framework dependency.

**Decision.** Document the API with [Scribe](https://scribe.knuckles.wtf/laravel)
(`knuckleswtf/scribe`, a dev dependency). Output `type: static` writes HTML, an
OpenAPI spec and a Postman collection into `backend/public/docs`, served next to
the API at `/docs`. Each endpoint is documented with docblocks on its invokable
controller (`@group`, `@bodyParam`, `@response`, `@responseField`), reusing the
exact example values already asserted in `tests/Feature/Http`. Response calls are
disabled, so generation is deterministic and touches no database. The generated
output and Scribe's `.scribe/` cache are committed; `make docs` regenerates them.

**Alternatives considered.**
- *A hand-written OpenAPI file* — rejected: drifts from the code and restates
  what the routes and form requests already declare.
- *`type: laravel` (Blade views served through a route)* — rejected: it needs
  Scribe registered at runtime and emits Blade that Pint would then police.
  `static` emits only HTML/JSON/YAML, so it never touches the Pint/PHPStan
  surface (PHPStan already runs on `src/` only).
- *Attribute-only annotations / L5-Swagger* — rejected: PHP attributes for the
  nested JSON responses are more verbose than a docblock carrying the exact
  example, for no gain here.
- *Response calls (Scribe hitting the live app)* — rejected: non-deterministic,
  needs seeded database state, and would mutate the single persisted machine.

**Trade-offs.** The documentation metadata lives as docblocks in the
Infrastructure controllers — HTTP-boundary annotations in the layer that already
owns HTTP concerns; Domain and Application stay untouched. Committing the
generated HTML means it appears in diffs and must be regenerated (`make docs`)
when an endpoint changes — the price for a reference that works immediately after
`make up` and is reviewable in the pull request.
