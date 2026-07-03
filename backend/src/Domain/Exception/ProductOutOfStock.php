<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Exception;

/**
 * Raised when the requested product has no remaining stock.
 */
final class ProductOutOfStock extends VendingMachineException
{
    public static function forSelector(string $selector): self
    {
        return new self(
            sprintf('Product "%s" is out of stock.', $selector),
        );
    }
}
