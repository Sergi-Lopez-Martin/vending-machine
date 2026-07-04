<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;
use VendingMachine\Infrastructure\Persistence\DatabaseVendingMachineRepository;

it('resolves the repository port to the database implementation', function (): void {
    expect(app(VendingMachineRepository::class))->toBeInstanceOf(DatabaseVendingMachineRepository::class);
});

it('provisions the default machine on first access and persists it', function (): void {
    $repository = app(VendingMachineRepository::class);

    $machine = $repository->get();

    $selectors = array_map(static fn (Product $product): string => $product->selector(), $machine->products());
    $prices = array_map(static fn (Product $product): int => $product->price()->cents(), $machine->products());
    $stocks = array_map(static fn (Product $product): int => $product->stock(), $machine->products());

    expect($selectors)->toBe(['WATER', 'JUICE', 'SODA'])
        ->and($prices)->toBe([65, 100, 150])
        ->and($stocks)->toBe([5, 5, 5])
        ->and($machine->coinInventory()->quantityOf(Coin::FIVE_CENTS))->toBe(10)
        ->and($machine->coinInventory()->quantityOf(Coin::TEN_CENTS))->toBe(10)
        ->and($machine->coinInventory()->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(10)
        ->and($machine->coinInventory()->quantityOf(Coin::ONE_UNIT))->toBe(0)
        ->and($machine->insertedCoins()->isEmpty())->toBeTrue()
        ->and(DB::table('vending_machine')->count())->toBe(1);
});

it('round-trips the full machine state, escrowed coins included', function (): void {
    $saved = VendingMachine::reconstitute(
        [
            Product::create('WATER', Money::fromCents(70), 2),
            Product::create('TEA', Money::fromCents(120), 0),
        ],
        CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 3)->with(Coin::ONE_UNIT, 1),
        CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::FIVE_CENTS),
    );

    app(VendingMachineRepository::class)->save($saved);

    // A fresh instance proves the state survives outside the object graph.
    $loaded = (new DatabaseVendingMachineRepository(DB::connection()))->get();

    expect($loaded->products())->toHaveCount(2)
        ->and($loaded->products()[0]->selector())->toBe('WATER')
        ->and($loaded->products()[0]->price()->cents())->toBe(70)
        ->and($loaded->products()[0]->stock())->toBe(2)
        ->and($loaded->products()[1]->selector())->toBe('TEA')
        ->and($loaded->products()[1]->stock())->toBe(0)
        ->and($loaded->coinInventory()->equals($saved->coinInventory()))->toBeTrue()
        ->and($loaded->insertedCoins()->equals($saved->insertedCoins()))->toBeTrue()
        ->and($loaded->credit()->cents())->toBe(15);
});

it('keeps a single row across repeated saves', function (): void {
    $repository = app(VendingMachineRepository::class);

    $machine = $repository->get();
    $machine->insertCoin(Coin::TEN_CENTS);
    $repository->save($machine);
    $repository->save($machine);

    expect(DB::table('vending_machine')->count())->toBe(1)
        ->and($repository->get()->credit()->cents())->toBe(10);
});

/*
|--------------------------------------------------------------------------
| Pessimistic locking (see ADR-006)
|--------------------------------------------------------------------------
|
| A true concurrent-purchase test (two buyers racing for the last unit) is
| deliberately absent. It would need two load-modify-save cycles overlapping
| in time on two database connections, and the test runner is a single
| PHP thread: the second connection's SELECT ... FOR UPDATE would block
| inside the very thread that must make the first connection commit — a
| self-deadlock, not a reproduction of the race. Forking would work, but the
| pcntl extension is not in the runtime image, and parallel HTTP clients
| against a live server cannot run inside the per-test transaction that
| keeps the test database clean.
|
| What the suite pins instead is the mechanism: the two tests below assert
| that every command cycle wraps a SELECT ... FOR UPDATE in a transaction
| committed by save(), and that the read-only state query does neither.
| Given that, serialization of the two buyers is PostgreSQL row-lock
| semantics: the second FOR UPDATE waits for the first transaction to
| commit and then sees its writes, so the second buyer is refused with
| PRODUCT_OUT_OF_STOCK instead of both buyers vending the same last unit.
|
*/

it('wraps the command load-modify-save cycle in a transaction with SELECT ... FOR UPDATE', function (): void {
    $baseLevel = DB::transactionLevel();
    DB::enableQueryLog();

    $repository = app(VendingMachineRepository::class);

    $machine = $repository->get();

    // The lock is held between get() and save(): the transaction is open.
    expect(DB::transactionLevel())->toBe($baseLevel + 1);

    $machine->insertCoin(Coin::TEN_CENTS);
    $repository->save($machine);

    $selects = array_column(DB::getQueryLog(), 'query');

    expect(DB::transactionLevel())->toBe($baseLevel)
        ->and(array_filter($selects, fn (string $sql): bool => str_contains($sql, 'for update')))
        ->not->toBeEmpty();
});

it('recovers when a domain rule rejects the cycle between get() and save()', function (): void {
    $baseLevel = DB::transactionLevel();

    // No credit: the handler loads (and locks) the machine, then the
    // aggregate throws and save() never runs — the cycle is abandoned.
    $this->postJson('/api/machine/purchase', ['selector' => 'WATER'])
        ->assertUnprocessable();

    // The next command cycle must roll the abandoned transaction back,
    // take the lock again and commit durably.
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();

    expect(DB::transactionLevel())->toBe($baseLevel);

    $this->getJson('/api/machine')->assertOk()->assertJson(['creditInCents' => 25]);
});

it('reads without locking or opening a transaction on the state query', function (): void {
    $baseLevel = DB::transactionLevel();
    DB::enableQueryLog();

    $this->getJson('/api/machine')->assertOk();

    $selects = array_column(DB::getQueryLog(), 'query');

    expect(DB::transactionLevel())->toBe($baseLevel)
        ->and(array_filter($selects, fn (string $sql): bool => str_contains($sql, 'for update')))
        ->toBeEmpty();
});
