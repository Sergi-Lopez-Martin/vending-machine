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
