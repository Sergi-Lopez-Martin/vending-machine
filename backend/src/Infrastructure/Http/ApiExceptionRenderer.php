<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http;

use Illuminate\Http\JsonResponse;
use Throwable;
use VendingMachine\Application\Exception\UnacceptedCoin;
use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Exception\InsufficientCredit;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\Exception\UnknownProductSelector;

/**
 * Maps business exceptions to HTTP responses. The statuses and error codes
 * below are the API's error contract: clients branch on "error" and can show
 * "message" as-is.
 */
final class ApiExceptionRenderer
{
    /** @var array<class-string<Throwable>, array{status: int, error: string}> */
    private const array MAP = [
        UnknownProductSelector::class => ['status' => 404, 'error' => 'UNKNOWN_PRODUCT_SELECTOR'],
        ProductOutOfStock::class => ['status' => 409, 'error' => 'PRODUCT_OUT_OF_STOCK'],
        CannotFormExactChange::class => ['status' => 409, 'error' => 'CANNOT_FORM_EXACT_CHANGE'],
        InsufficientCredit::class => ['status' => 422, 'error' => 'INSUFFICIENT_CREDIT'],
        UnacceptedCoin::class => ['status' => 422, 'error' => 'UNACCEPTED_COIN'],
    ];

    public static function render(Throwable $exception): JsonResponse
    {
        // A business exception without a mapping is a programming error: the
        // distinctive 500 code makes the missing entry impossible to miss
        // without mislabeling the failure as a client error.
        $mapping = self::MAP[$exception::class]
            ?? ['status' => 500, 'error' => 'UNMAPPED_DOMAIN_ERROR'];

        return new JsonResponse(
            [
                'error' => $mapping['error'],
                'message' => $exception->getMessage(),
            ],
            $mapping['status'],
        );
    }
}
