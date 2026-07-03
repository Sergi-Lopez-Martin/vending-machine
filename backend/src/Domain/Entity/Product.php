<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Entity;

use InvalidArgumentException;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\ValueObject\Money;

/**
 * A product slot in the machine: selector, price and remaining stock.
 * Products are data, not code branches: adding one requires no domain changes.
 */
final class Product
{
    private function __construct(
        private readonly string $selector,
        private readonly Money $price,
        private int $stock,
    ) {
        if ($selector === '') {
            throw new InvalidArgumentException('Product selector cannot be empty.');
        }

        self::assertValidStock($stock);
    }

    public static function create(string $selector, Money $price, int $stock): self
    {
        return new self($selector, $price, $stock);
    }

    public function selector(): string
    {
        return $this->selector;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function stock(): int
    {
        return $this->stock;
    }

    public function hasStock(): bool
    {
        return $this->stock > 0;
    }

    public function decrementStock(): void
    {
        if (! $this->hasStock()) {
            throw ProductOutOfStock::forSelector($this->selector);
        }

        $this->stock--;
    }

    public function replaceStock(int $stock): void
    {
        self::assertValidStock($stock);

        $this->stock = $stock;
    }

    private static function assertValidStock(int $stock): void
    {
        if ($stock < 0) {
            throw new InvalidArgumentException(
                sprintf('Product stock cannot be negative, got %d.', $stock),
            );
        }
    }
}
