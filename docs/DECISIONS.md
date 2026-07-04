# Architecture Decision Records

Decisions that shape the backend, in the order they were made. Each entry
records the context, the decision, the alternatives that were considered, and
the trade-offs we accepted. Frontend decisions will be appended when the Nuxt
client lands (Phases 7–8).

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
