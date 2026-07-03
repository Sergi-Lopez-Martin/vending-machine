<?php

declare(strict_types=1);

use VendingMachine\Application\Command\InsertCoin;
use VendingMachine\Application\Command\InsertCoinHandler;
use VendingMachine\Application\Command\ServiceMachine;
use VendingMachine\Application\Command\ServiceMachineHandler;
use VendingMachine\Application\Exception\UnacceptedCoin;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\ValueObject\Coin;

function stockOf(VendingMachine $machine, string $selector): int
{
    foreach ($machine->products() as $product) {
        if ($product->selector() === $selector) {
            return $product->stock();
        }
    }

    throw new RuntimeException(sprintf('No product with selector "%s".', $selector));
}

it('replaces the coin inventory and the stock per selector', function (): void {
    $repository = anInMemoryRepository();

    (new ServiceMachineHandler($repository))(new ServiceMachine(
        coinInventory: [5 => 2, 100 => 1],
        stockBySelector: ['WATER' => 9, 'SODA' => 0],
    ));

    $machine = $repository->get();
    expect($machine->coinInventory()->quantityOf(Coin::FIVE_CENTS))->toBe(2)
        ->and($machine->coinInventory()->quantityOf(Coin::TEN_CENTS))->toBe(0)
        ->and($machine->coinInventory()->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(0)
        ->and($machine->coinInventory()->quantityOf(Coin::ONE_UNIT))->toBe(1)
        ->and(stockOf($machine, 'WATER'))->toBe(9)
        ->and(stockOf($machine, 'SODA'))->toBe(0)
        ->and(stockOf($machine, 'JUICE'))->toBe(5);
});

it('propagates an unknown selector without touching the machine', function (): void {
    $repository = anInMemoryRepository();
    $handler = new ServiceMachineHandler($repository);

    expect(fn () => $handler(new ServiceMachine([], ['WATER' => 9, 'BEER' => 3])))
        ->toThrow(UnknownProductSelector::class)
        ->and(stockOf($repository->get(), 'WATER'))->toBe(5);
});

it('rejects a coin denomination the machine cannot hold', function (): void {
    $repository = anInMemoryRepository();
    $handler = new ServiceMachineHandler($repository);

    expect(fn () => $handler(new ServiceMachine([3 => 10], [])))
        ->toThrow(UnacceptedCoin::class, 'The machine does not accept 3-cent coins.');
});

it('leaves the coins inserted by the customer untouched', function (): void {
    $repository = anInMemoryRepository();
    (new InsertCoinHandler($repository))(new InsertCoin(25));

    (new ServiceMachineHandler($repository))(new ServiceMachine([10 => 5], []));

    expect($repository->get()->credit()->cents())->toBe(25);
});
