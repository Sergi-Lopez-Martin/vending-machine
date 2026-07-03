<?php

declare(strict_types=1);

use VendingMachine\Application\Query\GetMachineStateHandler;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

it('exposes the full machine state as primitives', function (): void {
    $machine = VendingMachine::create(
        [
            Product::create('WATER', Money::fromCents(65), 2),
            Product::create('SODA', Money::fromCents(150), 0),
        ],
        CoinCollection::empty()->with(Coin::TEN_CENTS, 3),
    );
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $repository = anInMemoryRepository($machine);

    $state = (new GetMachineStateHandler($repository))();

    expect($state->creditInCents)->toBe(25)
        ->and($state->products)->toHaveCount(2)
        ->and($state->products[0]->selector)->toBe('WATER')
        ->and($state->products[0]->priceInCents)->toBe(65)
        ->and($state->products[0]->stock)->toBe(2)
        ->and($state->products[1]->selector)->toBe('SODA')
        ->and($state->products[1]->priceInCents)->toBe(150)
        ->and($state->products[1]->stock)->toBe(0);
});

it('lists every accepted denomination in the coin counts, zeroes included', function (): void {
    $machine = VendingMachine::create(
        [Product::create('WATER', Money::fromCents(65), 2)],
        CoinCollection::empty()->with(Coin::TEN_CENTS, 3),
    );
    $machine->insertCoin(Coin::TWENTY_FIVE_CENTS);
    $repository = anInMemoryRepository($machine);

    $state = (new GetMachineStateHandler($repository))();

    expect($state->insertedCoins)->toBe([5 => 0, 10 => 0, 25 => 1, 100 => 0])
        ->and($state->coinInventory)->toBe([5 => 0, 10 => 3, 25 => 0, 100 => 0]);
});
