<?php

declare(strict_types=1);

namespace VendingMachine\Application\Exception;

use DomainException;

/**
 * Raised when a coin denomination the machine does not accept reaches a use
 * case. The domain Coin enum cannot represent such a coin, so this rule is
 * enforced here, during the primitive-to-domain translation.
 */
final class UnacceptedCoin extends DomainException
{
    public static function ofValue(int $cents): self
    {
        return new self(
            sprintf('The machine does not accept %d-cent coins.', $cents),
        );
    }
}
