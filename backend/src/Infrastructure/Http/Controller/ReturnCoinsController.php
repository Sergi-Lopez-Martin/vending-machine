<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use VendingMachine\Application\Command\ReturnCoins;
use VendingMachine\Application\Command\ReturnCoinsHandler;

final readonly class ReturnCoinsController
{
    public function __construct(private ReturnCoinsHandler $handler) {}

    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'returnedCoins' => ($this->handler)(new ReturnCoins),
        ]);
    }
}
