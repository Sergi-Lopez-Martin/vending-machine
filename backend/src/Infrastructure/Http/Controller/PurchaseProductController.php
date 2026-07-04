<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use VendingMachine\Application\Command\PurchaseProduct;
use VendingMachine\Application\Command\PurchaseProductHandler;
use VendingMachine\Infrastructure\Http\Request\PurchaseProductRequest;

final readonly class PurchaseProductController
{
    public function __construct(private PurchaseProductHandler $handler) {}

    public function __invoke(PurchaseProductRequest $request): JsonResponse
    {
        $result = ($this->handler)(new PurchaseProduct($request->selector()));

        return new JsonResponse([
            'product' => $result->productSelector,
            'changeInCents' => $result->changeInCents,
        ]);
    }
}
