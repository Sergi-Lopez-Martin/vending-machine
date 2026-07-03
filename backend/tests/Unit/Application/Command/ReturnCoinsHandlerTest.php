<?php

declare(strict_types=1);

use VendingMachine\Application\Command\InsertCoin;
use VendingMachine\Application\Command\InsertCoinHandler;
use VendingMachine\Application\Command\ReturnCoins;
use VendingMachine\Application\Command\ReturnCoinsHandler;

// Acceptance example 2: 0.10, 0.10, RETURN-COIN -> 0.10, 0.10
it('returns the exact coins inserted and clears the credit', function (): void {
    $repository = anInMemoryRepository();
    $insert = new InsertCoinHandler($repository);
    $insert(new InsertCoin(10));
    $insert(new InsertCoin(10));

    $returned = (new ReturnCoinsHandler($repository))(new ReturnCoins);

    expect($returned)->toBe([10, 10])
        ->and($repository->get()->credit()->isZero())->toBeTrue();
});

it('lists the returned coins highest denomination first', function (): void {
    $repository = anInMemoryRepository();
    $insert = new InsertCoinHandler($repository);
    $insert(new InsertCoin(5));
    $insert(new InsertCoin(100));
    $insert(new InsertCoin(25));

    $returned = (new ReturnCoinsHandler($repository))(new ReturnCoins);

    expect($returned)->toBe([100, 25, 5]);
});

it('returns nothing when no coins were inserted', function (): void {
    $repository = anInMemoryRepository();

    $returned = (new ReturnCoinsHandler($repository))(new ReturnCoins);

    expect($returned)->toBe([]);
});
