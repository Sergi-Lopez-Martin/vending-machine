<?php

declare(strict_types=1);

use VendingMachine\Domain\ValueObject\Coin;

it('values each accepted denomination in cents', function (): void {
    expect(Coin::FIVE_CENTS->value)->toBe(5)
        ->and(Coin::TEN_CENTS->value)->toBe(10)
        ->and(Coin::TWENTY_FIVE_CENTS->value)->toBe(25)
        ->and(Coin::ONE_UNIT->value)->toBe(100);
});

it('converts to a money amount', function (): void {
    expect(Coin::TWENTY_FIVE_CENTS->money()->cents())->toBe(25);
});

it('lists denominations from highest to lowest for the greedy algorithm', function (): void {
    expect(Coin::descending())->toBe([
        Coin::ONE_UNIT,
        Coin::TWENTY_FIVE_CENTS,
        Coin::TEN_CENTS,
        Coin::FIVE_CENTS,
    ]);
});
