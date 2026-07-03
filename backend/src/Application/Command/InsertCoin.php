<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

/**
 * Intention: drop one coin into the machine's slot.
 */
final readonly class InsertCoin
{
    public function __construct(public int $coinValueInCents) {}
}
