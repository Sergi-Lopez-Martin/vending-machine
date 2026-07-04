<?php

declare(strict_types=1);

use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\Event\CoinsReturned;
use VendingMachine\Domain\Event\ProductVended;
use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Exception\InsufficientCredit;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * @param  list<Product>  $products
 */
function aMachine(?array $products = null, ?CoinCollection $coinInventory = null): VendingMachine
{
    return VendingMachine::create(
        $products ?? [
            Product::create('WATER', Money::fromCents(65), 5),
            Product::create('JUICE', Money::fromCents(100), 5),
            Product::create('SODA', Money::fromCents(150), 5),
        ],
        $coinInventory ?? CoinCollection::empty(),
    );
}

it('starts with no credit and no inserted coins', function (): void {
    $machine = aMachine();

    expect($machine->credit()->isZero())->toBeTrue()
        ->and($machine->insertedCoins()->isEmpty())->toBeTrue();
});

it('accumulates credit as coins are inserted', function (): void {
    $machine = aMachine();

    $machine->insertCoin(Coin::ONE_UNIT);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->insertCoin(Coin::FIVE_CENTS);

    expect($machine->credit()->cents())->toBe(130);
});

it('rejects a catalog with duplicate selectors', function (): void {
    aMachine([
        Product::create('WATER', Money::fromCents(65), 5),
        Product::create('WATER', Money::fromCents(80), 3),
    ]);
})->throws(InvalidArgumentException::class, 'Duplicate product selector "WATER"');

it('reconstitutes a machine from persisted state, escrowed coins included', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 2);
    $escrow = CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::TEN_CENTS);

    $machine = VendingMachine::reconstitute(
        [Product::create('WATER', Money::fromCents(65), 3)],
        $inventory,
        $escrow,
    );

    expect($machine->credit()->cents())->toBe(20)
        ->and($machine->insertedCoins()->equals($escrow))->toBeTrue()
        ->and($machine->coinInventory()->equals($inventory))->toBeTrue()
        ->and($machine->products()[0]->stock())->toBe(3);
});

it('vends normally on a reconstituted machine with escrowed credit', function (): void {
    $machine = VendingMachine::reconstitute(
        [Product::create('WATER', Money::fromCents(65), 5)],
        CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 2)->with(Coin::TEN_CENTS, 2),
        CoinCollection::fromCoins(Coin::ONE_UNIT),
    );

    $change = $machine->vend('WATER');

    expect($change->equals(CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS)))->toBeTrue()
        ->and($machine->credit()->isZero())->toBeTrue();
});

it('rejects reconstituting a catalog with duplicate selectors', function (): void {
    VendingMachine::reconstitute(
        [
            Product::create('WATER', Money::fromCents(65), 5),
            Product::create('WATER', Money::fromCents(80), 3),
        ],
        CoinCollection::empty(),
        CoinCollection::empty(),
    );
})->throws(InvalidArgumentException::class, 'Duplicate product selector "WATER"');

// Acceptance example 2: 0.10, 0.10, RETURN-COIN -> 0.10, 0.10
it('returns the exact coins inserted, not an equivalent amount', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::FIVE_CENTS, 4);
    $machine = aMachine(coinInventory: $inventory);

    $machine->insertCoin(Coin::TEN_CENTS);
    $machine->insertCoin(Coin::TEN_CENTS);

    $returned = $machine->returnCoins();

    expect($returned->equals(CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::TEN_CENTS)))->toBeTrue()
        ->and($machine->credit()->isZero())->toBeTrue()
        ->and($machine->coinInventory()->equals($inventory))->toBeTrue();
});

it('returns an empty collection when nothing was inserted', function (): void {
    $machine = aMachine();

    expect($machine->returnCoins()->isEmpty())->toBeTrue()
        ->and($machine->releaseEvents())->toBe([]);
});

// Acceptance example 1: 1, 0.25, 0.25, GET-SODA -> SODA
it('vends a product paid with exact credit and gives no change', function (): void {
    $machine = aMachine();

    $machine->insertCoin(Coin::ONE_UNIT);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);

    $change = $machine->vend('SODA');

    expect($change->isEmpty())->toBeTrue()
        ->and($machine->credit()->isZero())->toBeTrue()
        ->and($machine->products()[2]->stock())->toBe(4);
});

// Acceptance example 3: 1, GET-WATER -> WATER, 0.25, 0.10
it('vends a product and gives change from the machine inventory', function (): void {
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 2)
        ->with(Coin::TEN_CENTS, 2);
    $machine = aMachine(coinInventory: $inventory);

    $machine->insertCoin(Coin::ONE_UNIT);

    $change = $machine->vend('WATER');

    expect($change->equals(CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS)))->toBeTrue()
        ->and($machine->credit()->isZero())->toBeTrue();
});

it('merges the inserted coins into the inventory when the sale completes', function (): void {
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 2)
        ->with(Coin::TEN_CENTS, 2);
    $machine = aMachine(coinInventory: $inventory);

    $machine->insertCoin(Coin::ONE_UNIT);
    $machine->vend('WATER');

    // Inventory = initial - change (0.25 + 0.10) + inserted (1.00).
    $expected = CoinCollection::empty()
        ->with(Coin::ONE_UNIT, 1)
        ->with(Coin::TWENTY_FIVE_CENTS, 1)
        ->with(Coin::TEN_CENTS, 1);

    expect($machine->coinInventory()->equals($expected))->toBeTrue();
});

it('rejects an unknown selector', function (): void {
    aMachine()->vend('COFFEE');
})->throws(UnknownProductSelector::class, 'No product is assigned to selector "COFFEE"');

it('rejects a product that is out of stock and preserves the credit', function (): void {
    $machine = aMachine([Product::create('WATER', Money::fromCents(65), 0)]);
    $machine->insertCoin(Coin::ONE_UNIT);

    expect(fn () => $machine->vend('WATER'))
        ->toThrow(ProductOutOfStock::class, 'Product "WATER" is out of stock')
        ->and($machine->credit()->cents())->toBe(100);
});

it('reports out of stock before checking the credit', function (): void {
    $machine = aMachine([Product::create('WATER', Money::fromCents(65), 0)]);

    $machine->vend('WATER');
})->throws(ProductOutOfStock::class);

it('rejects a purchase with insufficient credit and preserves it', function (): void {
    $machine = aMachine();
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);

    expect(fn () => $machine->vend('SODA'))
        ->toThrow(InsufficientCredit::class, 'the price is 150 cents but only 25 cents were inserted')
        ->and($machine->credit()->cents())->toBe(25);
});

it('refuses the sale and leaves the machine untouched when exact change cannot be formed', function (): void {
    $machine = aMachine(coinInventory: CoinCollection::empty());
    $machine->insertCoin(Coin::ONE_UNIT);

    expect(fn () => $machine->vend('WATER'))->toThrow(CannotFormExactChange::class)
        ->and($machine->credit()->cents())->toBe(100)
        ->and($machine->products()[0]->stock())->toBe(5)
        ->and($machine->coinInventory()->isEmpty())->toBeTrue()
        ->and($machine->returnCoins()->equals(CoinCollection::fromCoins(Coin::ONE_UNIT)))->toBeTrue();
});

it('keeps inserted coins out of the change pool until the sale completes (escrow)', function (): void {
    // Credit 0.75 for a 0.65 water: the change (0.10) exists among the inserted
    // coins, but escrowed coins are not part of the inventory yet, so the sale
    // is refused.
    $machine = aMachine(coinInventory: CoinCollection::empty());

    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->insertCoin(Coin::TEN_CENTS);
    $machine->insertCoin(Coin::TEN_CENTS);
    $machine->insertCoin(Coin::FIVE_CENTS);

    $machine->vend('WATER');
})->throws(CannotFormExactChange::class);

it('services the machine: replaces the change inventory and sets stock per selector', function (): void {
    $machine = aMachine();
    $machine->insertCoin(Coin::ONE_UNIT);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $machine->vend('SODA');

    $refill = CoinCollection::empty()->with(Coin::TEN_CENTS, 20)->with(Coin::FIVE_CENTS, 20);
    $machine->service($refill, ['SODA' => 10, 'WATER' => 8]);

    expect($machine->coinInventory()->equals($refill))->toBeTrue()
        ->and($machine->products()[2]->stock())->toBe(10)
        ->and($machine->products()[0]->stock())->toBe(8)
        ->and($machine->products()[1]->stock())->toBe(5);
});

it('does not touch the coins inserted by a customer during service', function (): void {
    $machine = aMachine();
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);

    $machine->service(CoinCollection::empty()->with(Coin::FIVE_CENTS, 10), []);

    expect($machine->credit()->cents())->toBe(25)
        ->and($machine->returnCoins()->equals(CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS)))->toBeTrue();
});

it('rejects service for an unknown selector before changing any stock', function (): void {
    $machine = aMachine();

    expect(fn () => $machine->service(CoinCollection::empty(), ['WATER' => 9, 'COFFEE' => 3]))
        ->toThrow(UnknownProductSelector::class)
        ->and($machine->products()[0]->stock())->toBe(5);
});

it('records a ProductVended event when a sale completes', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 2)->with(Coin::TEN_CENTS, 2);
    $machine = aMachine(coinInventory: $inventory);
    $machine->insertCoin(Coin::ONE_UNIT);

    $machine->vend('WATER');

    $events = $machine->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(ProductVended::class)
        ->and($events[0]->selector)->toBe('WATER')
        ->and($events[0]->price->cents())->toBe(65)
        ->and($events[0]->change->total()->cents())->toBe(35);
});

it('records a CoinsReturned event when coins are given back', function (): void {
    $machine = aMachine();
    $machine->insertCoin(Coin::TEN_CENTS);

    $machine->returnCoins();

    $events = $machine->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(CoinsReturned::class)
        ->and($events[0]->coins->equals(CoinCollection::fromCoins(Coin::TEN_CENTS)))->toBeTrue();
});

it('releases events once: the buffer is cleared after handing them over', function (): void {
    $machine = aMachine();
    $machine->insertCoin(Coin::TEN_CENTS);
    $machine->returnCoins();

    $machine->releaseEvents();

    expect($machine->releaseEvents())->toBe([]);
});

it('records no events when an operation is rejected', function (): void {
    $machine = aMachine(coinInventory: CoinCollection::empty());
    $machine->insertCoin(Coin::ONE_UNIT);

    expect(fn () => $machine->vend('WATER'))->toThrow(CannotFormExactChange::class)
        ->and($machine->releaseEvents())->toBe([]);
});
