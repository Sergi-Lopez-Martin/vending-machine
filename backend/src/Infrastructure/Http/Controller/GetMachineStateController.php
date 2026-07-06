<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use VendingMachine\Application\Dto\ProductState;
use VendingMachine\Application\Query\GetMachineStateHandler;

/**
 * The single representation of machine state. Mutation endpoints return only
 * what the physical machine emits; clients refetch this endpoint afterwards.
 */
final readonly class GetMachineStateController
{
    public function __construct(private GetMachineStateHandler $handler) {}

    /**
     * Get machine state
     *
     * The single source of truth for the machine: the current credit, every
     * product slot, the coins currently escrowed, and the machine's own change
     * inventory. Clients refetch this after every mutation. All monetary values
     * are integer cents (65 = 0.65).
     *
     * @group Customer
     *
     * @response 200 scenario="Freshly serviced machine" {"creditInCents": 0, "products": [{"selector": "WATER", "priceInCents": 65, "stock": 5}, {"selector": "JUICE", "priceInCents": 100, "stock": 5}, {"selector": "SODA", "priceInCents": 150, "stock": 5}], "insertedCoins": {"5": 0, "10": 0, "25": 0, "100": 0}, "coinInventory": {"5": 10, "10": 10, "25": 10, "100": 0}}
     *
     * @responseField creditInCents integer Total value of the escrowed coins, in cents.
     * @responseField products object[] The product slots, in display order.
     * @responseField products[].selector string The selector code (e.g. WATER).
     * @responseField products[].priceInCents integer The price, in integer cents.
     * @responseField products[].stock integer Units currently available.
     * @responseField insertedCoins object Escrowed coins as denomination(cents) => quantity.
     * @responseField coinInventory object Machine change stock as denomination(cents) => quantity.
     */
    public function __invoke(): JsonResponse
    {
        $state = ($this->handler)();

        return new JsonResponse([
            'creditInCents' => $state->creditInCents,
            'products' => array_map(
                static fn (ProductState $product): array => [
                    'selector' => $product->selector,
                    'priceInCents' => $product->priceInCents,
                    'stock' => $product->stock,
                ],
                $state->products,
            ),
            'insertedCoins' => $state->insertedCoins,
            'coinInventory' => $state->coinInventory,
        ]);
    }
}
