<?php

declare(strict_types=1);

namespace VendingMachine\Application\Dto;

/**
 * Read model of the whole machine. Coin counts always list every accepted
 * denomination, zeroes included, so consumers get a predictable shape.
 */
final readonly class MachineState
{
    /**
     * @param  list<ProductState>  $products
     * @param  array<int, int>  $insertedCoins  coin value in cents => quantity
     * @param  array<int, int>  $coinInventory  coin value in cents => quantity
     */
    public function __construct(
        public int $creditInCents,
        public array $products,
        public array $insertedCoins,
        public array $coinInventory,
    ) {}
}
