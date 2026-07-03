<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Service;

use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * Computes change from a finite coin inventory, greedy from the highest denomination down.
 *
 * Greedy is not exhaustive: it can miss solutions that skip a high denomination
 * (e.g. 30 cents from {1x25, 3x10}). We accept that trade-off; when it fails the
 * sale is refused and the customer keeps their credit.
 */
final class ChangeCalculator
{
    /**
     * @throws CannotFormExactChange when the inventory cannot produce the exact amount
     */
    public function calculate(Money $amount, CoinCollection $inventory): CoinCollection
    {
        $remaining = $amount->cents();
        $change = CoinCollection::empty();

        foreach (Coin::descending() as $coin) {
            $taken = min(intdiv($remaining, $coin->value), $inventory->quantityOf($coin));

            $change = $change->with($coin, $taken);
            $remaining -= $taken * $coin->value;
        }

        if ($remaining > 0) {
            throw CannotFormExactChange::forAmount($amount);
        }

        return $change;
    }
}
