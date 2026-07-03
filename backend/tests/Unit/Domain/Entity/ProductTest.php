<?php

declare(strict_types=1);

use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\ValueObject\Money;

it('exposes its selector, price and stock', function (): void {
    $water = Product::create('WATER', Money::fromCents(65), 10);

    expect($water->selector())->toBe('WATER')
        ->and($water->price()->cents())->toBe(65)
        ->and($water->stock())->toBe(10);
});

it('rejects an empty selector', function (): void {
    Product::create('', Money::fromCents(65), 10);
})->throws(InvalidArgumentException::class, 'Product selector cannot be empty');

it('rejects negative stock', function (): void {
    Product::create('WATER', Money::fromCents(65), -1);
})->throws(InvalidArgumentException::class, 'Product stock cannot be negative');

it('knows whether it has stock', function (): void {
    expect(Product::create('WATER', Money::fromCents(65), 1)->hasStock())->toBeTrue()
        ->and(Product::create('WATER', Money::fromCents(65), 0)->hasStock())->toBeFalse();
});

it('decrements stock one unit per vend', function (): void {
    $water = Product::create('WATER', Money::fromCents(65), 2);

    $water->decrementStock();

    expect($water->stock())->toBe(1);
});

it('refuses to vend below zero stock', function (): void {
    $water = Product::create('WATER', Money::fromCents(65), 0);

    $water->decrementStock();
})->throws(ProductOutOfStock::class, 'Product "WATER" is out of stock');

it('replaces its stock during service', function (): void {
    $water = Product::create('WATER', Money::fromCents(65), 1);

    $water->replaceStock(10);

    expect($water->stock())->toBe(10);
});

it('rejects replacing stock with a negative amount', function (): void {
    Product::create('WATER', Money::fromCents(65), 1)->replaceStock(-5);
})->throws(InvalidArgumentException::class, 'Product stock cannot be negative');
