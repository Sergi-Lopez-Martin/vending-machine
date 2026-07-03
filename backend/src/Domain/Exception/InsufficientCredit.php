<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Exception;

use VendingMachine\Domain\ValueObject\Money;

/**
 * Raised when the inserted credit does not cover the product price.
 */
final class InsufficientCredit extends VendingMachineException
{
    public static function forPurchase(Money $price, Money $credit): self
    {
        return new self(
            sprintf('Insufficient credit: the price is %d cents but only %d cents were inserted.', $price->cents(), $credit->cents()),
        );
    }
}
