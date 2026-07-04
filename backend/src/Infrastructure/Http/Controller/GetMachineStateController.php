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
