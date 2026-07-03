<?php

declare(strict_types=1);

use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Service\ChangeCalculator;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

beforeEach(function (): void {
    $this->calculator = new ChangeCalculator;
});

it('returns no coins when no change is due', function (): void {
    $inventory = CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS);

    $change = $this->calculator->calculate(Money::zero(), $inventory);

    expect($change->isEmpty())->toBeTrue();
});

it('forms exact change with a single denomination', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 4);

    $change = $this->calculator->calculate(Money::fromCents(50), $inventory);

    expect($change->equals(CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 2)))->toBeTrue();
});

it('combines denominations greedily, highest first', function (): void {
    // Acceptance example 3: water (0.65) paid with 1.00 -> change 0.35 as 0.25 + 0.10.
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 2)
        ->with(Coin::TEN_CENTS, 2)
        ->with(Coin::FIVE_CENTS, 2);

    $change = $this->calculator->calculate(Money::fromCents(35), $inventory);

    expect($change->equals(CoinCollection::fromCoins(Coin::TWENTY_FIVE_CENTS, Coin::TEN_CENTS)))->toBeTrue();
});

it('falls back to lower denominations when the inventory runs out of higher ones', function (): void {
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 1)
        ->with(Coin::FIVE_CENTS, 10);

    $change = $this->calculator->calculate(Money::fromCents(50), $inventory);

    expect($change->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(1)
        ->and($change->quantityOf(Coin::FIVE_CENTS))->toBe(5)
        ->and($change->total()->cents())->toBe(50);
});

it('fails when the inventory is empty', function (): void {
    $this->calculator->calculate(Money::fromCents(5), CoinCollection::empty());
})->throws(CannotFormExactChange::class);

it('fails when the exact amount cannot be formed', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TEN_CENTS, 10);

    $this->calculator->calculate(Money::fromCents(35), $inventory);
})->throws(CannotFormExactChange::class, 'Cannot form exact change for 35 cents');

it('documents the accepted greedy limitation: a solution skipping a high denomination is not found', function (): void {
    // 30 cents could be formed as 3 x 10 cents, but greedy commits to the
    // 25-cent coin first and then fails, so the sale is refused.
    $inventory = CoinCollection::empty()
        ->with(Coin::TWENTY_FIVE_CENTS, 1)
        ->with(Coin::TEN_CENTS, 3);

    $this->calculator->calculate(Money::fromCents(30), $inventory);
})->throws(CannotFormExactChange::class);

it('does not mutate the inventory it calculates from', function (): void {
    $inventory = CoinCollection::empty()->with(Coin::TWENTY_FIVE_CENTS, 2);

    $this->calculator->calculate(Money::fromCents(25), $inventory);

    expect($inventory->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(2);
});
