<?php

declare(strict_types=1);

namespace VendingMachine\Application\Dto;

/**
 * Read model of one product slot, expressed in primitives for easy serialization.
 */
final readonly class ProductState
{
    public function __construct(
        public string $selector,
        public int $priceInCents,
        public int $stock,
    ) {}
}
