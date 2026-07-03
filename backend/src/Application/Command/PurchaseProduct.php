<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

/**
 * Intention: GET-{PRODUCT} — buy the product behind a selector with the credit inserted so far.
 */
final readonly class PurchaseProduct
{
    public function __construct(public string $selector) {}
}
