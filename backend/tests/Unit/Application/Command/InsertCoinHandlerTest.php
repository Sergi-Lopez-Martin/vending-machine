<?php

declare(strict_types=1);

use VendingMachine\Application\Command\InsertCoin;
use VendingMachine\Application\Command\InsertCoinHandler;
use VendingMachine\Application\Exception\UnacceptedCoin;

it('adds the inserted coin to the machine credit', function (): void {
    $repository = anInMemoryRepository();
    $handler = new InsertCoinHandler($repository);

    $handler(new InsertCoin(100));
    $handler(new InsertCoin(25));

    expect($repository->get()->credit()->cents())->toBe(125);
});

it('rejects a denomination the machine does not accept', function (): void {
    $repository = anInMemoryRepository();
    $handler = new InsertCoinHandler($repository);

    expect(fn () => $handler(new InsertCoin(50)))
        ->toThrow(UnacceptedCoin::class, 'The machine does not accept 50-cent coins.')
        ->and($repository->get()->credit()->isZero())->toBeTrue();
});
