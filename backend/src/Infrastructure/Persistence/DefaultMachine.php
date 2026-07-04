<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Persistence;

use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * Factory-fresh machine state: the catalog from the problem statement and
 * enough change to serve the acceptance examples.
 */
final class DefaultMachine
{
    public static function create(): VendingMachine
    {
        return VendingMachine::create(
            [
                Product::create('WATER', Money::fromCents(65), 5),
                Product::create('JUICE', Money::fromCents(100), 5),
                Product::create('SODA', Money::fromCents(150), 5),
            ],
            CoinCollection::empty()
                ->with(Coin::FIVE_CENTS, 10)
                ->with(Coin::TEN_CENTS, 10)
                ->with(Coin::TWENTY_FIVE_CENTS, 10),
        );
    }
}
