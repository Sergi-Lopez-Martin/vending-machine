<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Exception;

/**
 * Raised when no product in the catalog is assigned to the requested selector.
 */
final class UnknownProductSelector extends VendingMachineException
{
    public static function forSelector(string $selector): self
    {
        return new self(
            sprintf('No product is assigned to selector "%s".', $selector),
        );
    }
}
