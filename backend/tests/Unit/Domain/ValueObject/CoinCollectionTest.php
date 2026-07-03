<?php

declare(strict_types=1);

use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;

it('starts empty', function (): void {
    $collection = CoinCollection::empty();

    expect($collection->isEmpty())->toBeTrue()
        ->and($collection->total()->isZero())->toBeTrue()
        ->and($collection->quantityOf(Coin::TEN_CENTS))->toBe(0);
});

it('is built from a list of coins', function (): void {
    $collection = CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::TEN_CENTS, Coin::ONE_UNIT);

    expect($collection->quantityOf(Coin::TEN_CENTS))->toBe(2)
        ->and($collection->quantityOf(Coin::ONE_UNIT))->toBe(1)
        ->and($collection->quantityOf(Coin::FIVE_CENTS))->toBe(0);
});

it('counts coins per denomination when adding', function (): void {
    $collection = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 2)
        ->with(Coin::TWENTY_FIVE_CENTS);

    expect($collection->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(3);
});

it('rejects adding a negative quantity', function (): void {
    CoinCollection::empty()->with(Coin::FIVE_CENTS, -1);
})->throws(InvalidArgumentException::class, 'Coin quantity cannot be negative');

it('totals the value of all coins', function (): void {
    $collection = CoinCollection::fromCoins(Coin::ONE_UNIT, Coin::TWENTY_FIVE_CENTS, Coin::TWENTY_FIVE_CENTS);

    expect($collection->total()->cents())->toBe(150);
});

it('merges two collections', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TEN_CENTS, 5);
    $inserted = CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::ONE_UNIT);

    $merged = $inventory->merge($inserted);

    expect($merged->quantityOf(Coin::TEN_CENTS))->toBe(6)
        ->and($merged->quantityOf(Coin::ONE_UNIT))->toBe(1);
});

it('subtracts another collection', function (): void {
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 3)
        ->with(Coin::TEN_CENTS, 2);

    $remaining = $inventory->subtract(CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS, Coin::TEN_CENTS));

    expect($remaining->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(2)
        ->and($remaining->quantityOf(Coin::TEN_CENTS))->toBe(0);
});

it('refuses to subtract more coins than it holds', function (): void {
    CoinCollection::fromCoins(Coin::FIVE_CENTS)->subtract(CoinCollection::fromCoins(Coin::FIVE_CENTS, Coin::FIVE_CENTS));
})->throws(InvalidArgumentException::class, 'only 1 available');

it('compares collections by coin counts, not by construction order', function (): void {
    $a = CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::ONE_UNIT);
    $b = CoinCollection::fromCoins(Coin::ONE_UNIT, Coin::TEN_CENTS);

    expect($a->equals($b))->toBeTrue()
        ->and($a->equals($b->with(Coin::TEN_CENTS)))->toBeFalse()
        ->and(CoinCollection::empty()->equals(CoinCollection::empty()))->toBeTrue();
});

it('expands into a flat list of coins, highest denomination first', function (): void {
    $collection = CoinCollection::fromCoins(Coin::TEN_CENTS, Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS);

    expect($collection->toCoins())->toBe([Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS, Coin::TEN_CENTS]);
});

it('is immutable: operations return new instances', function (): void {
    $original = CoinCollection::fromCoins(Coin::TEN_CENTS);

    $original->with(Coin::ONE_UNIT);
    $original->merge(CoinCollection::fromCoins(Coin::FIVE_CENTS));
    $original->subtract(CoinCollection::fromCoins(Coin::TEN_CENTS));

    expect($original->quantityOf(Coin::TEN_CENTS))->toBe(1)
        ->and($original->total()->cents())->toBe(10);
});
