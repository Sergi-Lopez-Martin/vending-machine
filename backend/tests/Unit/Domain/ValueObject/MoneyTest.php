<?php

declare(strict_types=1);

use VendingMachine\Domain\ValueObject\Money;

it('is created from an integer amount of cents', function (): void {
    expect(Money::fromCents(65)->cents())->toBe(65);
});

it('rejects a negative amount', function (): void {
    Money::fromCents(-1);
})->throws(InvalidArgumentException::class, 'Money cannot be negative');

it('provides a zero amount', function (): void {
    expect(Money::zero()->cents())->toBe(0)
        ->and(Money::zero()->isZero())->toBeTrue()
        ->and(Money::fromCents(5)->isZero())->toBeFalse();
});

it('adds two amounts', function (): void {
    $sum = Money::fromCents(25)->add(Money::fromCents(10));

    expect($sum->cents())->toBe(35);
});

it('subtracts a smaller or equal amount', function (): void {
    expect(Money::fromCents(100)->subtract(Money::fromCents(65))->cents())->toBe(35)
        ->and(Money::fromCents(65)->subtract(Money::fromCents(65))->isZero())->toBeTrue();
});

it('refuses to subtract more than it holds', function (): void {
    Money::fromCents(10)->subtract(Money::fromCents(25));
})->throws(InvalidArgumentException::class, 'Money cannot be negative');

it('compares amounts for equality by value', function (): void {
    expect(Money::fromCents(65)->equals(Money::fromCents(65)))->toBeTrue()
        ->and(Money::fromCents(65)->equals(Money::fromCents(100)))->toBeFalse();
});

it('orders amounts', function (): void {
    $credit = Money::fromCents(100);
    $price = Money::fromCents(65);

    expect($credit->isGreaterThanOrEqualTo($price))->toBeTrue()
        ->and($price->isGreaterThanOrEqualTo($price))->toBeTrue()
        ->and($price->isGreaterThanOrEqualTo($credit))->toBeFalse()
        ->and($price->isLessThan($credit))->toBeTrue()
        ->and($credit->isLessThan($price))->toBeFalse();
});

it('is immutable: arithmetic returns new instances', function (): void {
    $original = Money::fromCents(50);

    $original->add(Money::fromCents(25));
    $original->subtract(Money::fromCents(25));

    expect($original->cents())->toBe(50);
});
