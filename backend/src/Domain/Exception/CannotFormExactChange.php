<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Exception;

use VendingMachine\Domain\ValueObject\Money;

/**
 * Raised when the machine's coin inventory cannot produce the exact change amount.
 */
final class CannotFormExactChange extends VendingMachineException
{
    public static function forAmount(Money $amount): self
    {
        return new self(
            sprintf('Cannot form exact change for %d cents with the available coin inventory.', $amount->cents()),
        );
    }
}
