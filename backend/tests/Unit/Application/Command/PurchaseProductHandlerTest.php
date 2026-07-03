<?php

declare(strict_types=1);

use VendingMachine\Application\Command\InsertCoin;
use VendingMachine\Application\Command\InsertCoinHandler;
use VendingMachine\Application\Command\PurchaseProduct;
use VendingMachine\Application\Command\PurchaseProductHandler;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Exception\InsufficientCredit;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

// Acceptance example 3: 1.00, GET-WATER -> WATER, 0.25, 0.10
it('vends the product and returns the change, highest denomination first', function (): void {
    $repository = anInMemoryRepository();
    (new InsertCoinHandler($repository))(new InsertCoin(100));

    $result = (new PurchaseProductHandler($repository))(new PurchaseProduct('WATER'));

    expect($result->productSelector)->toBe('WATER')
        ->and($result->changeInCents)->toBe([25, 10])
        ->and($repository->get()->credit()->isZero())->toBeTrue();
});

it('decrements stock and folds the inserted coins into the coin inventory', function (): void {
    $repository = anInMemoryRepository(VendingMachine::create(
        [Product::create('WATER', Money::fromCents(65), 1)],
        CoinCollection::empty()
            ->with(Coin::TWENTY_FIVE_CENTS)
            ->with(Coin::TEN_CENTS),
    ));
    (new InsertCoinHandler($repository))(new InsertCoin(100));

    (new PurchaseProductHandler($repository))(new PurchaseProduct('WATER'));

    $machine = $repository->get();
    expect($machine->products()[0]->stock())->toBe(0)
        ->and($machine->coinInventory()->quantityOf(Coin::ONE_UNIT))->toBe(1)
        ->and($machine->coinInventory()->quantityOf(Coin::TWENTY_FIVE_CENTS))->toBe(0)
        ->and($machine->coinInventory()->quantityOf(Coin::TEN_CENTS))->toBe(0);
});

it('propagates an unknown selector and keeps the credit', function (): void {
    $repository = anInMemoryRepository();
    (new InsertCoinHandler($repository))(new InsertCoin(100));
    $handler = new PurchaseProductHandler($repository);

    expect(fn () => $handler(new PurchaseProduct('BEER')))
        ->toThrow(UnknownProductSelector::class)
        ->and($repository->get()->credit()->cents())->toBe(100);
});

it('propagates an out-of-stock product and keeps the credit', function (): void {
    $repository = anInMemoryRepository(VendingMachine::create(
        [Product::create('WATER', Money::fromCents(65), 0)],
        CoinCollection::empty(),
    ));
    (new InsertCoinHandler($repository))(new InsertCoin(100));
    $handler = new PurchaseProductHandler($repository);

    expect(fn () => $handler(new PurchaseProduct('WATER')))
        ->toThrow(ProductOutOfStock::class)
        ->and($repository->get()->credit()->cents())->toBe(100);
});

it('propagates insufficient credit', function (): void {
    $repository = anInMemoryRepository();
    (new InsertCoinHandler($repository))(new InsertCoin(25));
    $handler = new PurchaseProductHandler($repository);

    expect(fn () => $handler(new PurchaseProduct('WATER')))
        ->toThrow(InsufficientCredit::class)
        ->and($repository->get()->credit()->cents())->toBe(25);
});

it('propagates a refused sale when exact change cannot be formed, keeping the credit', function (): void {
    $repository = anInMemoryRepository(VendingMachine::create(
        [Product::create('WATER', Money::fromCents(65), 5)],
        CoinCollection::empty(),
    ));
    (new InsertCoinHandler($repository))(new InsertCoin(100));
    $handler = new PurchaseProductHandler($repository);

    expect(fn () => $handler(new PurchaseProduct('WATER')))
        ->toThrow(CannotFormExactChange::class)
        ->and($repository->get()->credit()->cents())->toBe(100)
        ->and($repository->get()->products()[0]->stock())->toBe(5);
});
