<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Event;

use VendingMachine\Domain\ValueObject\CoinCollection;

/**
 * RETURN-COIN completed: the exact coins inserted were given back.
 */
final readonly class CoinsReturned implements DomainEvent
{
    public function __construct(
        public CoinCollection $coins,
    ) {}
}
