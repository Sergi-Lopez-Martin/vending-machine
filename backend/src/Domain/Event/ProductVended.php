<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Event;

use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * A sale completed: the product was dispensed together with its change.
 */
final readonly class ProductVended implements DomainEvent
{
    public function __construct(
        public string $selector,
        public Money $price,
        public CoinCollection $change,
    ) {}
}
