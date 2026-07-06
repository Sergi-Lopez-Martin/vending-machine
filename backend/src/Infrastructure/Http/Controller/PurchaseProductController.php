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

    /**
     * Purchase a product (GET-{PRODUCT})
     *
     * Vends the product behind the selector when the escrowed credit covers its
     * price and the machine can form exact change. On success the credit clears,
     * the stock decrements, and the escrowed coins join the change inventory.
     *
     * @group Customer
     *
     * @bodyParam selector string required The product selector to vend. Example: WATER
     *
     * @response 200 scenario="Overpaid; change returned" {"product": "WATER", "changeInCents": [25, 10]}
     * @response 404 scenario="Unknown selector" {"error": "UNKNOWN_PRODUCT_SELECTOR", "message": "No product is assigned to selector \"COLA\"."}
     * @response 409 scenario="Out of stock; credit preserved" {"error": "PRODUCT_OUT_OF_STOCK", "message": "Product \"WATER\" is out of stock."}
     * @response 409 scenario="Exact change cannot be formed; sale refused" {"error": "CANNOT_FORM_EXACT_CHANGE", "message": "Cannot form exact change for 35 cents with the available coin inventory."}
     * @response 422 scenario="Credit below the price" {"error": "INSUFFICIENT_CREDIT", "message": "Insufficient credit: the price is 150 cents but only 10 cents were inserted."}
     *
     * @responseField product string The selector of the vended product.
     * @responseField changeInCents integer[] Change coins returned, highest denomination first.
     */
    public function __invoke(PurchaseProductRequest $request): JsonResponse
    {
        $result = ($this->handler)(new PurchaseProduct($request->selector()));

        return new JsonResponse([
            'product' => $result->productSelector,
            'changeInCents' => $result->changeInCents,
        ]);
    }
}
