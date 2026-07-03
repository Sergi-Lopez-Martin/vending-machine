<?php

declare(strict_types=1);

namespace VendingMachine\Application\Dto;

/**
 * Outcome of a completed purchase: what was dispensed and the change to give back.
 */
final readonly class PurchaseResult
{
    /**
     * @param  list<int>  $changeInCents  coin values, highest denomination first
     */
    public function __construct(
        public string $productSelector,
        public array $changeInCents,
    ) {}
}
