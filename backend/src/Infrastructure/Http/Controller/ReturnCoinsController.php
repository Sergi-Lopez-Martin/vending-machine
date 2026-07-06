<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use VendingMachine\Application\Command\ReturnCoins;
use VendingMachine\Application\Command\ReturnCoinsHandler;

final readonly class ReturnCoinsController
{
    public function __construct(private ReturnCoinsHandler $handler) {}

    /**
     * Return inserted coins (RETURN-COIN)
     *
     * Returns the exact coins the customer inserted so far — the same physical
     * pieces, not equivalent value — and clears the credit. Escrowed coins never
     * touch the machine's change inventory.
     *
     * @group Customer
     *
     * @response 200 scenario="Two 0.10 coins were inserted" {"returnedCoins": [10, 10]}
     *
     * @responseField returnedCoins integer[] The coin values returned, in cents.
     */
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'returnedCoins' => ($this->handler)(new ReturnCoins),
        ]);
    }
}
